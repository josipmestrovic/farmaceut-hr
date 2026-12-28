# Rollback

Svaki merge u `main` dobije oznaku `izdanje-<kratki-sha>`. Oznaku radi workflow `.github/workflows/oznaka-izdanja.yml`.

Agent ne deploya. Josip deploya ručno. Rollback je povratak koda na prethodnu oznaku, a zatim Josipov deploy.

## Nađi prethodno izdanje

```bash
git fetch --tags
git tag -l 'izdanje-*' --sort=-creatordate
```

## Vrati main na prethodnu oznaku

Ovo radi samo ako je dogovoreno. Ne briši povijest i ne radi force push.

```bash
git checkout main
git pull origin main
git revert -m 1 <merge-commit>
```

`-m 1` čuva liniju `main`. Nakon reverta otvori PR kao i inače. Kad je PR spojen, nastaje nova oznaka izdanja.

Ako treba samo pogledati staro stanje, bez mijenjanja `main`:

```bash
git checkout izdanje-<kratki-sha>
```

Zatim se vrati na granu rada.

## Što rollback ne radi

- Ne vraća bazu podataka.
- Ne deploya staging ni produkciju.
- Ne briše oznake izdanja.
