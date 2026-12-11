# Modo Accessibility

[Polska wersja](README.md)

**Local accessibility toolbar for Modo CMS 3.x**: larger text, high contrast,
grayscale, underlined links, readable font and reduced motion. No external
services, no CDN and no visitor data sent anywhere.

Repository: [ModoCMS-Plugins/plugin-modo-accessibility](https://github.com/ModoCMS-Plugins/plugin-modo-accessibility)

☕ Support: [ko-fi.com/multicolorplugins](https://ko-fi.com/multicolorplugins)

---

## 1. Installation

1. Download the repository (**Code → Download ZIP**) or clone it.
2. Copy the **contents** into `plugins/modo-accessibility/`.
3. Enable **Modo Accessibility** in **Plugins → Plugins**.
4. Open **Plugins → Modo Accessibility** and choose the modules.
5. Clear the page cache if caching is enabled.

Requirements: PHP 8.0+, Modo CMS 3.0+.

---

## 2. Features

- floating accessibility button (left/right),
- text size −2 to +2,
- high contrast,
- grayscale,
- underlined links,
- readable font and line height,
- reduced animation and transitions,
- preferences saved in `localStorage` and applied before the first paint,
- keyboard support, `aria-expanded`, close with Esc,
- `[modo_accessibility]` shortcode for manual placement,
- PL/EN, no CDN.

---

## 3. Shortcode

```text
[modo_accessibility]
```

The widget is also injected in the footer automatically when enabled.

---

## 4. Admin

- floating button toggle,
- left/right position,
- button label,
- module selection,
- help and shortcode preview.

---

## 5. Privacy and data

The plugin creates no tables, stores no IP addresses and sends no data to
external services. Preferences stay in the visitor's browser (`localStorage`).

---

## 6. Limitations

- the toolbar supports accessibility but **does not replace** a WCAG audit,
- high contrast and grayscale use a CSS filter on the whole page,
- themes may still need their own contrast fixes,
- no integration with external accessibility scanners.

---

## 7. Credits

- **All in One Accessibility** — **Skynet**, [repo](https://github.com/GetSimpleCMS-CE-plugins/plugin-All_in_One_Accessibility). Functional inspiration only; the Modo CMS implementation was written independently and does not copy the original code.

---

## 8. License

MIT — see [LICENSE](LICENSE).
