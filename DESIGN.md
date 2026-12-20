# Waqtak design notes

The web side (`server/public/css/app.css`) and the app (`mobile_app/lib/theme.dart`)
read from the same token set. Change a value in one place and both surfaces follow.

## Colour

| Token | Value | Used for |
| --- | --- | --- |
| ink-950 | `#060A12` | page background |
| ink-900 | `#0A1020` | app bar, sheets |
| ink-850 | `#0D1526` | surfaces |
| ink-800 | `#111B2F` | cards |
| ink-750 | `#16223A` | raised rows, hover |
| line | `rgba(148,163,184,.13)` | borders, dividers |
| text | `#E9EEF8` | primary text |
| text-muted | `#9AA8C0` | secondary text |
| text-dim | `#6D7B95` | labels, hints |
| primary | `#5B8CFF` | actions, active nav, links |
| primary-2 | `#7C5CFF` | gradient partner for the brand mark |
| mint | `#35D0A5` | the block happening **now**, completion, success |
| amber | `#F5B544` | high priority, warnings, offline |
| rose | `#F2708A` | overdue, destructive actions |
| violet | `#A78BFA` | personal category default |

Rules that keep it calm:

- One accent per idea. Mint only ever means "this is happening now" or "done".
- Category colour is a 4px rail and a 13% tint chip, never a filled card.
- Nothing is pure white; the brightest surface is `#16223A`.
- Depth comes from a single soft shadow plus a 1px border, not from elevation stacks.

## Type

Family: **IBM Plex Sans Arabic** (400 / 500 / 600 / 700), bundled as TTF in
`server/public/fonts/` and `mobile_app/assets/fonts/`. One family for Arabic and
Latin, so mixed strings like `13:20 · عمل` keep the same weight and rhythm.

| Role | Size | Weight |
| --- | --- | --- |
| display | 34–38 | 700 |
| title | 21 | 600 |
| section | 17 | 600 |
| body | 15 | 400 |
| small | 13 | 400 |
| micro (chips, labels) | 12 | 500 |

Arabic gets `line-height: 1.65` (the app uses 1.6) because Plex Arabic has taller
ascenders than Latin. Numerals are tabular everywhere a time or count appears.

## Shape and spacing

Radii: `8 / 11 / 16 / 22 / 30` plus a pill. Spacing scale: `4 8 12 16 20 24 32 40 56`.
Cards are 22, inputs and buttons 11, chips and status badges a pill.

## RTL

- The whole layout is logical: `margin-inline-start`, `inset-inline-end`, `border-inline-start`.
  There is no `left`/`right` in the stylesheet except inside the flip helper.
- Chevrons for previous/next carry a `.flip` class that mirrors them in RTL, so
  "back" always points the way the reader came from.
- Time ranges (`13:20–15:20`) are wrapped in `.tnum` with `direction: ltr` so a range
  never reverses in an RTL sentence. Same for email addresses and server URLs.
- The app sets `Directionality` from the active locale and uses
  `AlignmentDirectional` / `EdgeInsetsDirectional` throughout.

## The timeline

The block that is running now is the only element allowed to glow: mint border, 12%
mint fill, a soft 26px shadow and a "دلوقتي" chip. Past blocks drop to 60% opacity.
That single visual rule is what makes the screen readable at a glance.

## Motion

150ms `ease` on hover and colour, 120ms on press (1px lift). No entrance animations on
data — the timeline should feel like a page, not a slideshow.
