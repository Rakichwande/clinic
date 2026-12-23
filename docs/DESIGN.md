# Design

Current look (colour values live in resources/css/app.css). Update this file when a new design is agreed.

- Colours: use theme classes (bg-background, bg-card, text-muted-foreground, bg-primary, text-destructive, border). No hex values in pages.
- Font: system UI font stack; all assets must work offline.
- Theme: deep teal primary and sidebar. Red (destructive) is only for emergencies, errors and destructive actions; warning and success tokens for status.
- Corners: the --radius variable (0.625rem).
- Page: the app layout adds padding and spacing; start with `<PageHeader title description actions />`.
- Components: Card, Button, Badge, Input, Label, Select from components/ui.
- Emergencies and errors must be clear by text or icon, not colour alone.
- Support light and dark mode.
