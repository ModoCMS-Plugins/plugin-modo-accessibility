# Modo Accessibility

[English version](README.en.md)

**Lokalny widget dostępności dla Modo CMS 3.x**: większy tekst, wysoki kontrast,
skala szarości, podkreślone linki, czytelna czcionka i ograniczenie animacji.
Bez zewnętrznych usług, bez CDN i bez wysyłania danych odwiedzających.

Repozytorium: [ModoCMS-Plugins/plugin-modo-accessibility](https://github.com/ModoCMS-Plugins/plugin-modo-accessibility)

☕ Wsparcie: [ko-fi.com/multicolorplugins](https://ko-fi.com/multicolorplugins)

---

## 1. Instalacja

1. Pobierz repozytorium (**Code → Download ZIP**) albo sklonuj je.
2. Skopiuj **zawartość** do `plugins/modo-accessibility/`.
3. Włącz **Modo Accessibility** w **Wtyczki → Wtyczki**.
4. Otwórz **Wtyczki → Modo Accessibility** i wybierz moduły.
5. Wyczyść cache stron, jeśli jest włączony.

Wymagania: PHP 8.0+, Modo CMS 3.0+.

---

## 2. Funkcje

- pływający przycisk dostępności (lewy/prawy róg),
- rozmiar tekstu: −2 do +2,
- wysoki kontrast,
- skala szarości,
- podkreślanie linków,
- czytelna czcionka i większa interlinia,
- ograniczenie animacji i przejść,
- zapis preferencji w `localStorage` i stosowanie przed pierwszym renderowaniem,
- obsługa klawiatury, `aria-expanded`, zamykanie klawiszem Esc,
- shortcode `[modo_accessibility]` do ręcznego umieszczenia,
- PL/EN, zero CDN.

---

## 3. Shortcode

```text
[modo_accessibility]
```

Widget jest też automatycznie wstrzykiwany w stopkę, jeśli opcja jest włączona.

---

## 4. Panel

- włącznik pływającego przycisku,
- pozycja lewa/prawa,
- etykieta przycisku,
- wybór modułów,
- pomoc i podgląd shortcode’u.

---

## 5. Prywatność i dane

Wtyczka nie tworzy tabel, nie zapisuje adresów IP i nie wysyła danych do
zewnętrznych usług. Preferencje pozostają w przeglądarce użytkownika
(`localStorage`).

---

## 6. Ograniczenia

- narzędzie wspiera dostępność, ale **nie zastępuje** audytu WCAG,
- wysoki kontrast i skala szarości działają przez filtr CSS na całej stronie,
- motyw może wymagać własnych poprawek kontrastu,
- brak integracji z zewnętrznymi skanerami dostępności.

---

## 7. Inspiracja

- **All in One Accessibility** — **Skynet**, [repo](https://github.com/GetSimpleCMS-CE-plugins/plugin-All_in_One_Accessibility). Inspiracja funkcjonalna; implementacja dla Modo CMS została napisana od zera i nie kopiuje kodu oryginału.

---

## 8. Licencja

MIT — szczegóły w pliku [LICENSE](LICENSE).
