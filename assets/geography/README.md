Local Philippine address dataset
===============================

Source: https://github.com/fish-and-bear/psgc
Snapshot commit: e360c9da26ae9455f357ab7d048389a1a8f05c2a
Downloaded: 2026-09-22. Upstream identifies its core as PSA PSGC Q1 2026.
License: MIT; see LICENSE. This is a community distribution of PSA data.

philippines.json retains PSGC codes, names and explicit parent relationships
from psgc/data/core/{provinces,cities,barangays}.json. It contains 102 province
or equivalent parent groups (82 provinces plus upstream special parent groups),
1,656 cities/municipalities and 42,010 barangays. Equivalent parent groups let
addresses outside a province use the same selection flow without inventing a
province relationship. No runtime request to an external API is made.

To update, download a reviewed upstream snapshot, project psgc_code/name and
province_code/city_code to this schema, validate every parent reference and
unique code, and keep existing codes needed by saved addresses. Do not silently
remove retired locations that existing records still reference.
