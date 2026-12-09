# LUNÉA Voyages

Sistem web për menaxhimin e një agjencie turistike: destinacionet, ofertat, rezervimet, pagesat dhe përdoruesit.

## Funksionalitetet

- **Administratori:** menaxhon destinacionet, ofertat, rezervimet dhe pagesat, si dhe krijon llogaritë e stafit.
- **Stafi:** menaxhon rezervimet dhe pagesat.
- **Klienti:** regjistrohet, kërkon oferta, rezervon, anulon rezervime dhe shkarkon dokumente PDF.
- **API JSON:** ofron funksionalitete për destinacionet, ofertat, rezervimet dhe pagesat.

## Teknologjitë

HTML, CSS, JavaScript, PHP, MySQL, PDO, Composer, Dompdf, Laragon.

## Instalimi

1. Instaloni Laragon dhe aktivizoni Apache dhe MySQL.
2. Vendoseni projektin në `C:\laragon\www\agjencia\Raporti_Teknik4\`.
3. Instaloni Composer (nëse mungon) dhe në folderin e projektit ekzekutoni:
   ```bash
   composer install
   ```

4. Në phpMyAdmin importoni `database/schema.sql`, i cili krijon databazën `agjencia_turistike` dhe tabelat.
5. Kontrolloni parametrat e lidhjes në `database/config.php`.
6. Hapeni projektin në: `http://localhost/agjencia/Raporti_Teknik4/index.php`.

## Llogaritë

- **Klienti:** krijohet përmes regjistrimit.
- **Administratori:** krijohet paraprakisht në databazë dhe kyçet në sistem përmes kredencialeve të përcaktuara.
- **Stafi:** krijohet nga administratori.

## Struktura e projektit

`admin/`, `staff/`, `client/`, `api/`, `assets/`, `database/`, `documents/`, `includes/`, `docs/`.

## Dokumentimi i API-së

Shihni [docs/API.md](docs/API.md).

## Deployment

Projekti aktualisht ekzekutohet vetëm lokalisht dhe nuk ka URL publike.