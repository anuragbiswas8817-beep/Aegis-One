# Arix Theme

A clean AegisOne SDK port of the supplied Arix theme's visual language: indigo surfaces, rounded controls, light and dark schemes, alternative navigation and sign-in layouts, banner-led server cards, and configurable branding.

The package is discovered by the Panel as a bundled theme through `extensions.bundled`. It is named **Arix Theme** in **Admin > Themes** and uses the existing activation, session preview, settings, image upload, and safe-mode flows.

## Build and test

From `panel/`:

```sh
npm run build:themes
npm --prefix packages/themes/arix run typecheck
npm --prefix packages/themes/arix test
```

`npm run build` also builds and publishes this theme to `public/assets/extensions/arix`. Generated `dist` and published assets are not source files.

The port uses only the archive's visual assets and design reference. It does not include or execute the archive's legacy Pterodactyl PHP/JavaScript installer, its hardcoded local-storage assignments, or its nested `cracked.zip`.
