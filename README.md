# GSSST WordPress website

Custom WordPress theme for the G.S. Sanyal School of Telecommunication. Run locally with `docker compose up -d`, then open http://localhost:8000. Theme files are mounted into the WordPress container.

## Editing content

- **Landing Page:** hero, news/events, about and head message, department cards, academic resources, gallery, header/footer, and department social links.
- **Landing Page → Explore Department:** edit the section heading/introduction and add, remove or reorder the Research, Faculty, Labs and Alumni cards, including their icons, descriptions and links. Cards fill four desktop columns, two tablet columns and one phone column. Short News/Events lists shrink to their content instead of keeping an empty fixed-height panel.
- **Users → faculty user → Personal Info:** portrait, cover image, and social links. Choose a platform for a default icon or use Custom with an uploaded image symbol.
- **Users → faculty user → Other Details:** academic details and an official IIT Kharagpur profile URL to fetch research information. Faculty can update their own academic rank. Administrators manage Head of School appointments.
- **Projects:** publish department project records with current/completed status, investigator, sponsor, code, and related link.
- **Courses:** publish current courses or archive older ones, with faculty, code, description, and related link.
- **Research:** department project records and projects imported into faculty profiles appear once at `/research/#projects`, with normalized duplicate titles combined. Academics is a menu heading, and its child pages hold the programme and resource content. The old `/academics/` page redirects to the homepage academic links.
- **Jobs:** administrators manage vacancy details, categories, status, deadline, excerpt and full advertisement text. **Pages → Jobs** controls the introduction. The examples are labelled and do not accept applications. Open listings close automatically after their deadline; an Apply button appears only for an open listing with an application URL.
- **Pages → programme pages:** edit all M.Tech, Joint M.Tech/PhD, PhD and M.S. by Research text, section headings and reference links.
- **Pages → Academic Curriculum / Timetable & Exam Schedules / Academic Calendar:** edit the local sample headings, section buttons and tables directly in the WordPress block editor. These pages include table search; their sample courses, credits and dates are illustrative. Programme pages also contain editable sample requirements and local resource links. The local-content migration is `scripts/migrations/localize-academic-pages.php`; it replaces the earlier institute-linked resources and preserves the old programme copy in revisions/post metadata.
- **Alumni / Staff & Administration / Laboratories & Facilities / Research Areas:** administrator-managed directory records. Photos use Featured image. Alumni categories cover former faculty, students and staff. Research topics show faculty counts; selecting a topic lists the matching faculty profiles. Leave the faculty selection empty for automatic matching to saved research interests, or select faculty explicitly.

The Academics dropdown links directly to programme pages, curriculum, timetable and Jobs. Homepage/footer programme links point to `/#academics`; project links point to `/research/#projects`. No combined Academics overview is displayed. Existing custom destinations are preserved. `scripts/migrations/distribute-academics-and-jobs.php` applies this structure once through Docker, and `scripts/checks/check-academic-distribution.php` verifies Jobs permissions, deadlines and navigation.

The approved November 2026 structure uses About Us, People, Academics, Research and Internal. Individual programme destinations, Alumni, Staff and Labs are connected through the existing header settings. [The comparison and decisions](docs/content-review-2026-11-04.md) document every IIT Bombay reference page reviewed and the remaining content to supply. The one-time migration is `scripts/migrations/apply-content-review.php`; run it only through Docker against the intended WordPress instance. It preserves existing pages and records its completion in the database. `scripts/checks/check-content-review.php` checks permissions, sanitized saves and the configured pages using disposable draft records.

## Maintenance

Read [the project skill](skills/gssst-wordpress/SKILL.md) before theme changes.

### Code map

The active theme is in `wp-content/themes/cic-theme/`.

| Task | Start here |
| --- | --- |
| Change the layout or markup of a public page | `templates/`, grouped by homepage, People, Academics, Research, and other features |
| Change site settings or admin forms | `inc/admin/settings/`. Defaults, sanitization, menu registration, and individual settings screens have separate files. |
| Change faculty profiles, student records, or ERP imports | `inc/people/` |
| Change authentication or account recovery | `inc/auth/` |
| Change announcements, jobs, the gallery, or directory records | `inc/content/` and `inc/department/` |
| Change styles or browser behavior | `assets/`, grouped by feature. Shared styles are in `assets/shared/`, and admin assets are in `assets/admin/`. |
| Trace startup and shared assets | `functions.php`, `inc/shared/template-routing.php`, and `inc/shared/assets.php` |

The routing map resolves existing WordPress template IDs directly to feature templates. The root `header.php`, `footer.php`, and `index.php` contain the shared layout and WordPress fallback. Responsive rules load last from `assets/shared/responsive.css`.

Repository scripts are grouped by purpose. `scripts/migrations/` contains explicit content updates, `scripts/checks/` contains verification scripts, `scripts/fixtures/` contains demo seed scripts, `scripts/operations/` contains maintenance utilities, and `scripts/qa/` contains browser test pages.

### Formatting

Install the pinned development tools with `npm ci`. Run `npm run format` to format first-party PHP, JavaScript, CSS, and QA HTML. Run `npm run format:check` to check formatting. Third-party plugins and the bundled PDF.js files are outside that scope.

### Redis object cache

`docker compose up -d` runs the one-time setup container against the shared WordPress volume. It enables the Redis Object Cache plugin’s drop-in and verifies its connection to the internal `redis` service. Setup can be rerun with `docker compose run --rm wp-cli`. Check the setup log with `docker compose logs wp-cli`, or run `docker compose run --rm wp-cli wp redis status` for the connection status.

Redis keeps up to 128 MB of evictable WordPress cache objects. MySQL stores site content and password recovery limits, and the WordPress volume stores uploaded media. Redis is internal to Compose. The configuration caches WordPress objects across requests and leaves page rendering and authentication in WordPress.

The landing hero uses the approved 2172 × 724 `assets/images/hero-trees-towers-v3.webp` composition with centered cover sizing. Its building, trees and two telecom towers contain no static wave arcs. `assets/home/landing-page.js` projects the image's antenna-tip coordinates into the canvas for animated tower signals and cursor waves, including reduced-motion support. Separate homepage card interactions use a short CSS wave and gentle lift/zoom, disabled for reduced motion and coarse pointers. The lossless WebP preserves the approved artwork pixel for pixel.

The database and uploaded media live in the `db_data` and `wp_html` Docker volumes. The theme is bind-mounted from the checkout. Local PHP opcode caching is disabled so theme edits take effect on the next request.

To refresh WordPress and wait for the homepage health check:

```sh
docker compose up -d --wait wordpress
docker compose ps wordpress
```

Keep database snapshots outside the checkout. If you need to make one, create a private directory first and export to it:

```sh
backup_dir=$(mktemp -d)
docker compose exec -T db sh -c 'MYSQL_PWD="$MYSQL_PASSWORD" mysqldump --single-transaction --quick --no-tablespaces -u "$MYSQL_USER" "$MYSQL_DATABASE"' > "$backup_dir/wordpress.sql"
```

A database snapshot contains account data. Uploaded media is stored separately in the WordPress volume.

## Consolidated Academics (25 November 2026)

Academics now links directly to `/academics/`, without a programme dropdown. Edit headings, programme cards, URLs, button labels, order and expandable existing sample content under **Pages → Academics** using the block editor. Old programme pages remain stored; their public URLs redirect to the corresponding section. Local timetable/calendar/curriculum examples remain labelled.

The official ERP subject endpoint needs query parameters: `stuType=PG` selects postgraduate study, `splCode=GS1` selects Wireless Communications and Networks, and `curr_type=NEW` selects the new curriculum. The bare JSP does not select a course. No GSSST UG or research-degree ERP links were invented. The provided UG specialisation directory timed out during verification.

Run `docker compose exec -T wordpress php < scripts/migrations/consolidate-academics.php` once to apply the content/navigation migration. It preserves original programme content and skips subsequent runs so administrator edits survive. This section supersedes the earlier dropdown-only academic navigation description.

## Academic Cards and PDF reader

The Academic Cards admin menu now manages the cards on `/academics/`. Add a card, edit its title/description, add any number of labelled links, choose/upload an optional PDF and set its PDF title. Publish to display it, save as draft to hide it, and use Attributes → Order to arrange it. Pages → Academics controls the page heading and introduction in the conventional editor. This supersedes the earlier block-card workflow.

`inc/academics/overview-cards.php` handles administrator permissions, validation and admin fields. `scripts/migrations/upgrade-academic-cards.php` applies the one-time content upgrade; it archives the previous copy in page metadata and preserves original programme pages. Sample programme Details and sample-resource links are removed from the overview. No official PDFs are preselected. The locally bundled Mozilla PDF.js 6.5.438 reader includes page navigation, zoom, page text for assistive technology, Close/Escape, new-tab opening and optional download. Browsers without dialog/JavaScript support follow the direct PDF link.

Validate with `docker compose exec -T wordpress php < scripts/checks/check-academic-cards.php`.

## Faculty-owned research projects

Faculty can use Projects → Add Project to publish a title, description, excerpt and optional image, then mark the project Ongoing or Completed. They can edit and trash their own projects; administrators can manage all projects and assign the author. Ownership is based on WordPress author ID, including REST requests. Project permissions are separate from Pages and Courses. The full project page displays the description/status and retains any optional related website link. Published project records also appear on the creator’s faculty profile.

Existing saved ERP title lists remain unchanged; shared ERP entries are not automatically assigned to a guessed owner. `scripts/checks/check-faculty-projects.php` exercises create/publish/update/complete/delete and cross-owner REST restrictions using disposable posts, without changing users or existing project content.

## Research page presentation

The approved Research layout uses compact topic chips, a shorter hero, and three wider project cards per desktop row (two on tablets, one on phones). Full saved titles use lighter sans-serif typography; cards show a status dot, faculty initials/name and a plain View project link. The separate research stylesheet and script are `assets/research/research.css` and `assets/research/research.js`; card markup is in `templates/research/project-grid.php`.

Project search matches titles, faculty, sponsors and summaries. Ongoing/Completed filters use saved statuses. Load more reveals six projects at a time. Topics initially show 12 entries (8 on phones), with View all and the selected topic always retained. All records remain visible without JavaScript. No mockup text, invented categories or statuses were written to WordPress. `scripts/qa/qa-research.html` can be temporarily served locally to inspect 360/390/768/1440px layouts.

## News & Events carousel (27 November 2026)

The homepage uses a bottom-right horizontal five-second countdown within the active pagination dot and a quiet 900ms staggered reveal with a faint passing light. Hover freezes progress and rotation; pointer leave starts a fresh countdown. Keyboard focus, the archive view, document visibility and reduced-motion settings suspend automatic changes. Category tabs, direct announcement links, pagination dots and the in-card archive remain available. Landing card hover effects are now a 1px lift, muted border/shadow and a much fainter sweep; the announcement card has no hover sweep.

The one-time `scripts/migrations/refresh-landing-announcements.php` migration archives the identified test/demo records as drafts, preserving their previous content. Replacements comprise factual department updates and explicitly labelled institute events, sourced in `docs/landing-announcements-2026-11-27.md`. All posts/excerpts and carousel display counts remain editable under Landing Page → News & Events.
