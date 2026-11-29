# Dokumentimi i API-së – LUNÉA Voyages

## Autentikimi dhe autorizimi

API përdor sesionin e administratorit për autentikim dhe autorizim.
Për kërkesat që ndryshojnë të dhënat përdoret token-i CSRF
përmes header-it `X-CSRF-Token`.

## Entitetet

- Destinacionet
- Ofertat
- Rezervimet
- Pagesat

## Endpoint-et

| Metoda | Endpoint | Përshkrimi |
|---|---|---|
| GET | `/api/index.php?entity=ofertat` | Lista e ofertave |
| GET | `/api/index.php?entity=rezervimet&id=1` | Detajet e rezervimit |
| POST | `/api/index.php?entity=destinacionet` | Shtimi i destinacionit |
| PATCH | `/api/index.php?entity=rezervimet&id=1` | Përditësimi i rezervimit |
| DELETE | `/api/index.php?entity=ofertat&id=1` | Fshirja e ofertës |

## Kodet e përgjigjeve HTTP

| Kodi | Përshkrimi |
|---|---|
| 200 | Kërkesa u realizua me sukses |
| 201 | Rekordi u krijua me sukses |
| 401 | Përdorues i paautentikuar |
| 403 | Qasje e paautorizuar |
| 404 | Rekordi ose entiteti nuk u gjet |
| 409 | Konflikt me të dhënat ekzistuese |
| 419 | Token CSRF i pavlefshëm |
| 422 | Gabim gjatë validimit |

## Testimi

Testimi i API-së realizohet përmes Postman, duke përdorur
cookie-n e sesionit dhe token-in CSRF të administratorit.
Përgjigjet e API-së kthehen në formatin JSON.