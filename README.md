# Codru Festival

This repository contains the WordPress site for Codru Festival. The repository root is the WordPress web root.

The custom theme lives at:

```text
wp-content/themes/codrufestival
```

## Theme Frontend

The theme uses React Islands for interactive components rendered from PHP templates and mounted in the browser.

- React source lives in `wp-content/themes/codrufestival/assets/react-islands/src`.
- React components live in `wp-content/themes/codrufestival/assets/react-islands/src/components`.
- Components are registered in `wp-content/themes/codrufestival/assets/react-islands/src/main.jsx`.
- Built browser assets live in `wp-content/themes/codrufestival/assets/react-islands/dist`.
- WordPress enqueues the built JS and CSS from `wp-content/themes/codrufestival/functions.php`.
- PHP templates render islands with `codrufestival_react_island()`.

Currently registered islands:

- `ArtistExpandableCards`
- `BrandCultureCards`
- `CountdownBadge`
- `FestivalGallery`
- `FestivalReel`
- `NewsletterSignupTeaser`

## Install And Build

Production does not need Node.js. Build the React Islands locally and commit both the source files and the generated `dist` files.

From this repository root:

```bash
npm install --prefix wp-content/themes/codrufestival
npm run build --prefix wp-content/themes/codrufestival
```

For local watch builds:

```bash
npm run dev --prefix wp-content/themes/codrufestival
```

From the theme root:

```bash
cd wp-content/themes/codrufestival
npm install
npm run build
npm run dev
```

The committed build outputs are:

```text
wp-content/themes/codrufestival/assets/react-islands/dist/react-islands.js
wp-content/themes/codrufestival/assets/react-islands/dist/react-islands.css
wp-content/themes/codrufestival/assets/react-islands/dist/careers-form.js
```

Keep `node_modules/` uncommitted.

## Homepage Aftermovie And Photos

The homepage strip (`template-parts/front-page/festival-reel.php`, `FestivalReel`) shows the latest aftermovie and 16 photos from the **Gallery** page. For a new edition, change the YouTube ID, duration and poster in that template, and `CODRUFESTIVAL_REEL_PHOTOS` in `includes/festival-gallery.php`. Photos are matched by file name, in the order the layout needs. One that is missing from the gallery is replaced by another gallery photo.

## Careers

Jobs live under **Jobs** in wp-admin, grouped by **Jobs > Departments**. To move a job to another department, change it on the job or through Quick Edit. To close a job, unpublish it.

- Each job has focus areas, a location, an employment type and its own application questions (ACF, `acf-json/group_codru_job_opening.json`). Jobs and departments are translated with WPML, and a job only appears in a language once it has a translation there.
- The listing is a normal page using the **Careers** template. Department headings only show when jobs from more than one department are open. Create it once per environment, plus its English translation. Its slug is `jobs` in both languages and job URLs are `/jobs/<job>/`, both from `CODRUFESTIVAL_CAREERS_SLUG` in `includes/careers.php`. The older `/cariere/` and `/careers/` links redirect there.
- Every application asks for name, email, phone, up to 5 social links and a CV, and each job adds its own questions (2-3 about experience).
- Applications are emailed with `wp_mail()`, which Post SMTP handles, to the address in **Options > Careers**. The CV is attached to the email and is not stored on the server.
- The code is in `includes/careers.php`, `templates/careers.php` and `single-job_opening.php`.

The form is built with shadcn/ui components (`assets/react-islands/src/components/ui`, added with `npx shadcn@latest add <component>`). `attachment.jsx` is the exception: it is ported by hand because the upstream component requires Tailwind v4. Tailwind preflight is off and Bootstrap is loaded, so shadcn components need the `.codru-ui` class on a parent, or on their own element if they render in a portal. It defines their tokens and resets, in `assets/react-islands/src/styles.css`.

The form ships as a separate bundle, `careers-form.js`, that only job pages load. It uses React from `react-islands.js`. `npm run build` builds both bundles, and `npm run dev:careers-form` watches the form.

## Git Hooks

After cloning this repository, install the shared git hooks once:

```bash
./scripts/install-git-hooks.sh
```

The pre-commit hook rebuilds React Islands / Tailwind assets when staged theme source changes would affect the compiled CSS or JS. It then stages the updated `dist` files into the commit automatically.

The hook runs when staged files include theme PHP templates, React island source, or frontend build config under `wp-content/themes/codrufestival`.

## Updating An Island

1. Create or update a component in `wp-content/themes/codrufestival/assets/react-islands/src/components`.
2. Register the component in the `registry` object in `wp-content/themes/codrufestival/assets/react-islands/src/main.jsx`.
3. Render it from PHP with `codrufestival_react_island()`.
4. Run `npm run build --prefix wp-content/themes/codrufestival`.
5. Commit the updated source and `wp-content/themes/codrufestival/assets/react-islands/dist` files together.

Example PHP usage:

```php
<?php
codrufestival_react_island('CountdownBadge', array(
    'targetDate' => '2026-08-28T00:00:00+03:00',
    'title' => 'CODRU Festival',
    'dayLabel' => 'days left',
));
?>
```

## Tailwind CSS

Tailwind is compiled into `wp-content/themes/codrufestival/assets/react-islands/dist/react-islands.css` by the Vite build. Tailwind preflight is disabled in `wp-content/themes/codrufestival/tailwind.config.cjs` so it does not reset the existing WordPress theme styles.

After adding or changing Tailwind classes in PHP or React, rebuild locally and commit the updated CSS output. If classes are generated dynamically and Tailwind cannot detect them, make the class names explicit in source or add them to the safelist.

## CPanel Deployment

For CPanel, either point the domain document root at this repository root or deploy the contents of this repository directly into `public_html`.

### Automatic deploys

**Every push to `master` goes live within about a minute.** Keep unfinished work on a branch.

A cPanel cron job runs `scripts/deploy.sh` every minute. When `origin/master` has new commits, the script fast-forwards `public_html` and clears the LiteSpeed cache. It writes to `/home/codrufestival/deploy.log`, only when it deploys or fails.

WordPress core and plugins are updated on the server, so some files there differ from this repository. If a commit touches one of those files, git refuses the whole update, the site stays as it was and the log names the file. Fix the conflict and push again. To retry the same commit, delete `/home/codrufestival/.codru-deploy/failed`.

To pause deploys, delete the cron job in cPanel. **Git Version Control > Update from Remote** still works by hand.

### Building and requirements

Before deploying theme changes, run locally:

```bash
npm run build --prefix wp-content/themes/codrufestival
```

Production also needs:

- A valid production `wp-config.php`.
- The production database imported and connected.
- The production `wp-content/uploads` directory.
- Required plugins under `wp-content/plugins`.
- Working `.htaccess` and permalink settings.

Do not rely on Node.js, Vite, or `node_modules` on the production server.
