---
applyTo: "resources/js/**/*.tsx,resources/js/**/*.ts,resources/css/**/*.css"
---
- Follow docs/DESIGN.md.
- Reuse resources/js/components/ui before writing a new component. Icons: lucide-react.
- The layout is applied in resources/js/app.tsx; do not wrap a page in AppLayout.
- Forms use Inertia <Form> with Wayfinder actions from @/actions; links use @/routes. No hardcoded URLs.
- Show validation errors with InputError. Disable submit buttons while processing.
- Every list needs an empty state. Layouts must work on a phone and a desktop.
- Keep page files under about 300 lines; move sections into resources/js/components/<module>.
