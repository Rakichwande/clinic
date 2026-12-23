# Design

Current look (colour values live in resources/css/app.css). Update this file when a new design is agreed.

- Colours: use theme classes (bg-background, bg-card, text-muted-foreground, bg-primary, text-destructive, border). No hex values in pages.
- Font: system UI font stack; all assets must work offline.
- Corners: the --radius variable (0.625rem).
- Page: `grid gap-6`; header with title (`text-2xl font-semibold`), one muted line, actions on the right that wrap.
- Components: Card, Button, Badge, Input, Label, Select from components/ui.
- Emergencies and errors must be clear by text or icon, not colour alone.
- Support light and dark mode.
