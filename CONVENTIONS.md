# Konwencje projektu

Ustalenia architektoniczne obowiązujące w całym API. Dokument żywy — zmiana konwencji = aktualizacja tego pliku w tym samym commitcie.

## Stack i jakość kodu

- Symfony 7.4, API Platform 5, MongoDB ODM 3, PHP 8.4, Docker Compose (php-fpm + nginx + mongo).
- PHPStan **level 8** — 0 błędów, CS-Fixer `@Symfony`, PHPUnit 11 od pierwszego commita.
- Testy jednostkowe poza Dockerem (sandbox/lokalnie), testy funkcjonalne w Dockerze (wymagają ext-mongodb).

## Struktura katalogów — model per zasób

Wszystko związane z zasobem leży w jednym katalogu:

- `src/ApiResource/{Zasób}/{Zasób}.php` — definicja API Resource atrybutem PHP (`#[ApiResource]`)
- `src/ApiResource/{Zasób}/Document/` — encja (dokument MongoDB ODM); jedyne źródło prawdy
- `src/ApiResource/{Zasób}/Dto/` — Input / PatchInput / Output / Filter
- `src/ApiResource/{Zasób}/Repository/` — repozytorium ODM
- `src/ApiResource/{Zasób}/State/` — providerzy i procesory (po jednym na operację)

Kod generyczny, niezwiązany z żadnym zasobem, ląduje globalnie: `src/Attribute/FilterParam/`, `src/State/` (np. `CollectionPaginator`). Nie tworzymy wspólnych `src/Document` ani `src/Entity` — nowy zasób zakładamy zawsze katalogiem, kopiując układ `Monitor`.

`services.yaml` wyłącza z autowire `src/{Attribute,ApiResource/*/Dto,ApiResource/*/Document,ApiResource/*/Repository}/` — DTO, dokumenty i klasy repozytoriów nie są usługami.

## Modele i operacje

Warstwy dla zasobu `Monitor` (wzorzec dla każdego następnego zasobu):

- `Document/Monitor.php` — mapowanie ODM włącznie z ID. Gdy identyfikator nadaje klient, `#[ODM\Id(strategy: 'none', type: 'string')]` i to pole jest `_id` oraz częścią URI.
- `Dto/MonitorInput` — POST i PUT (pełna semantyka: brak/puste pole = default `''`/`null` → walidacja → **422**, nie 400).
- `Dto/MonitorPatchInput` — PATCH; wszystkie pola nullable; **konwencja: `null = bez zmiany`**; scalanie w procesorze przez `if (null !== $input->x)`. Konsekwencja: nie da się przez PATCH ustawić pola optional na `null` — tylko pełne PUT.
- `Dto/MonitorOutput` — wspólne wyjście wszystkich operacji odczytu/zapisu.
- Identyfikator zasobu jest nietykalny: nie występuje w PatchInput; PUT z mismatchem body vs URI → 422.

Semantyka POST: jeżeli zasób jest rozpoznawalny po ID nadawanym przez klienta, POST działa jak upsert (istnieje → pełne nadpisanie, odpowiedź 201).

Zasób bez jawnego id klienta, rozpoznawalny po kluczu naturalnym (`WorkerProfile`: application + environment + transportGroup): `_id` = hash znormalizowanego klucza (`Document/…::profileId()` — jedyne miejsce wyliczania i normalizacji, normalizacja obowiązkowa: sort + dedup), POST = upsert po tym kluczu. Klucz jest nietykalny: PATCH nie zawiera pól klucza (zmiana składu = inny profil, nowy POST), PUT weryfikuje, że ciało daje ten sam `profileId` co URI (mismatch → 422).

## State — providerzy i procesory

- **Po jednym Provider/Processor na operację** (`CreateMonitorProcessor`, `UpdateMonitorProcessor`, `MonitorItemProvider`, `MonitorCollectionProvider`…). Nie robimy jednego „mega procesora" z rozgałęzieniami po `$operation`.
- Persist jest własny (procesor przez `DocumentManager`), nie korzystamy z `PersistProcessor` API Platform — pułapka: klasy final/ODM nie przechodzą przez domyślny pipeline.

## Filtry kolekcji

- Search po liście identyfikatorów to **read-via-POST** (`/states/search`): input Dto walidowany Assert w body (occurrenceIds uuid, ≤ 100, pusta lista → 422), wrapper Output `{ totalItems, items }` (POST nie ma Hydra-paginacji), status 200, semantyka filtrów i sort jak w zagnieżdżonej kolekcji. Do długich list id — nie łamiemy limitu URL GET-a.
- Filtr to **value object**, nie klasa filtra API Platform: `Dto/{Zasób}Filter` (readonly, pola filtrów, brak defaultów na property — tylko w konstruktorze).
- Parsowanie query string (`$context['filters']`) ma **jedno** miejsce: `State/MonitorFilterFactory::fromContext()`. Tam też clampy (np. długość listy tagów ≤ 100).
- Repozytorium przyjmuje gotowy obiekt filtrów: `search({Zasób}Filter)` + osobne `countBy()`.
- Metadane filtrów do OpenAPI: atrybut generyczny `App\Attribute\FilterParam\FilterParam` (description/schema/required) na polach klasy filtrów; dekorator `FilterParametersMetadataFactory` (`decorates: api_platform.metadata.resource.metadata_collection_factory`, `decoration_priority: -100`) przekłada je na `QueryParameter`. Zasób podpina filtr przez `extraProperties: ['filter' => {Zasób}Filter::class]`.
- **Ripple na rodzica**: zasób zagnieżdżony może przy zapisie aktualizować dokument rodzica (np. `WorkerHeartbeat` z `stoppedAt ≠ null` ustawia stopkę na `Worker`). Robi to procesor zapisu wprost (repo `find` na rodzicu + setter + jeden `flush`); usunięcie wpisu dziecka **nie cofa** ripple.
- Semantyka filtru po tagach: **AND** (`$all`), syntax `?tags[]=a&tags[]=b` lub `?tags=a,b`.
- Semantyka filtru po etapie stanu (`MonitorState`, `?stage=`): **OR** (`$in`) — stan ma dokładnie jeden etap, więc AND nie miałby sensu; syntax jak przy tagach.
- Filtr po elemencie kolekcji (`Worker`, `?transport=`): **AND** (`$all` na polu collection w dokumencie); syntax jak przy tagach.
- Filtr zakresu dat (np. `?startedAfter=&startedBefore=`): wartości RFC3339, parsowane w FilterFactory do **mikrosekund od epoki** (int) i porównywane `$gte`/`$lte` na polu `{ pole }Ts` w dokumencie (BSON Date ma tylko milisekundy) — dokument trzyma string (kontrakt) + `Ts` (int) obok siebie; niepoprawna wartość = filtr pominięty.
- Filtr binarny „czy żyje" (`?alive=0|1`): mapowany w FilterFactory na `?bool`, w repo na `pole = null` / `pole $ne null`.

## Paginacja

- Offsetowa, wariant Hydra: `page` + `itemsPerPage` + `totalItems`; `paginationClientItemsPerPage: true` — klient może ograniczyć rozmiar strony.
- Generyczny paginator: `src/State/CollectionPaginator.php` (`@template T of object`, `@implements PaginatorInterface<T>` + `IteratorAggregate`; nie używać `int,T`).
- Kolekcje sortowane stabilnie **od najnowszego (desc)**: zasoby po `createdAt desc`; historie zdarzeń (`MonitorState`, `/api/monitors/{occurrenceId}/states`; `WorkerHeartbeat`, `/api/workers/{workerId}/heartbeats`) po `occurredAtTs desc` (najświeższy wpis na pierwszej stronie; chronologia zdarzeń niezależna od kolejności dojścia raportów).
- Tryb cursor/`?since` robimy **wyłącznie jako osobną operację** (osobny `uriTemplate`, np. `/monitors/stream` + dedykowane Output) — nie przekształcamy offsetowej paginacji in place.

## Logowanie

- Logi aplikacyjne przez `logger` (monolog-bundle), handler `main` → `php://stderr` + formatter JSON — log ma wychodzić w `docker logs` konsumenta, NIE do pliku `var/log/`.
- Poziom domyślny `info`; debug wyciszamy, nie logujemy PII/secrets.
- Access log serwera (Caddy/Caddyfile) to nie log aplikacji; `/health` ma `log_skip`, żeby sondy nie zalewały access loga.

## Nowy zasób — checklist

1. Katalog `src/ApiResource/{Zasób}/` wg układu `Monitor` (Resource + Document + Dto + Repository + State).
2. `Document` z mapowaniem ODM + indeksy pod filtry z tabeli pól.
3. Dto: Input (+PatchInput jeśli potrzeba PATCH) + Output + Filter.
4. Procesor/Provider per operacja; repo `search(Filter)` + `countBy()`.
5. Atrybuty `FilterParam` na polach filtrów, `extraProperties` na resource.
6. Zmiana tabeli pól = Document + Dto + procesor + repo + testy jednocześnie.

## Słowniki

- Kolekcja `dictionaries` (`Dictionary`), 4 typy (`Document/DictionaryType`): application, transport, bus, environment. Każdy typ = osobny zasób **GET kolekcja** (`/api/dictionary-applications` itd., jedna klasa z powtórzonym `#[ApiResource]`, typ w `extraProperties['type']`). Zero POST/PUT/PATCH — słownik jest pochodną stanów.
- Zasilanie zdarzeniowe: procesory `MonitorState` po zapisie dispatchują sygnał **`MonitorState/Event/MonitorStateSaved`** (stan + przy PUT/PATCH surowe wartości słownikowe sprzed zapisu); State nie wie o słownikach. Reaguje `Dictionary/Event/MonitorStateSavedSubscriber` → `State\DictionarySynchronizer`. Celowo nie lifecycle callback ODM: POST stanu idzie przez findAndModify z upsertem, omijający UnitOfWork. Jedno zasilanie = jeden `bulkWrite` (unordered, do 4 upsertów).
- Klucz wpisu: `_id = md5(typ|lower(trim(wartość)))` — „PayU" i „payu" to jeden wpis (`Dictionary::normalize`). Wpis trzyma oryginalną wartość (z pierwszego wystąpienia), `applications: []` (`$addToSet`), `count` (`$inc`) i `lastSeenAtTs`.
- Metadane: `count` rośnie tylko przy nowym/nadpisanym stanie — duplikat raportu (ten sam klucz naturalny) NIE liczy się (pilnuje tego `MonitorStateRepository::hasSameKey()` wywołana **przed** `createOrGet()`; wywołanie bez sygnału to decyzja State, bo to semantyka klucza naturalnego). `lastSeenAtTs` = `occurredAtTs` ostatniego stanu przynoszącego wartość.
- Zależność aplikacja↔wartość: przez listę `applications` na wpisie (nie pary); filtr `?application=` to równość po wartości znormalizowanej. Null/pusta wartość nie tworzy wpisu. PUT/PATCH zasila słownik tylko przy realnej zmianie pola słownikowego ( Subscriber porównuje `previousValues` z eventu z wartościami po zapisie, obie strony przez `Dictionary::normalize`).
- Sort: `count desc, value asc` (popularność; wyjątek od konwencji createdAt desc). Słownik jest append-only — usuwanie wpisów to osobny temat (cleanup), nie robi go zapis stanu.
