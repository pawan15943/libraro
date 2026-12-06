# Library SEO, trust details, Google profile and student selections

All four make a branch's **public page** (`libraryDetail`, `/{slug}`, `resources/views/site/library-details.blade.php`)
easier to find and easier to trust. That page already shows seats, fees and online seat booking.

## Website page link (Branches)

Each branch card on Branches shows a **Website page** strip with the public URL, a copy button and an **Open**
button. It only shows when the branch has a `slug`.

## Search listing + trust details (Settings, one set per library)

Saved in `library_settings` (one row per library), used on the page of **every** branch of the library:

| Field | Column | Used as |
| --- | --- | --- |
| Page title | `library_title` (existing) | `<title>` and `og:title`. `:branch` / `:city` are replaced. With more than one branch, the branch name is added when the title does not contain it. Empty means the old automatic title. |
| Description | `library_meta_description` (existing) | meta + og description (158 chars). |
| Keywords | `seo_keywords` | meta keywords, merged with the automatic ones (branch name, city). |
| Share image | `seo_share_image` (`public/upload/seo`) | `og:image`, falling back to the first branch photo. |
| Running since | `established_year` | "Since 2019" tag, schema.org `foundingDate`. |
| Website / Instagram / Facebook / YouTube | `website_url`, `instagram_url`, `facebook_url`, `youtube_url` | Icon row under the title, schema.org `sameAs`. Typed without `https://` is accepted. Social links must be on their own domain. |

## Google profile (Settings → Google profile, per branch)

`branches.google_profile_url` holds the Google Maps share link of each branch. Only Google domains are accepted
(google.*, goo.gl, g.page, g.co, share.google).

- The public page shows **See us on Google**, and the link is added to `sameAs`.

## Dashboard "View your profile"

The dashboard header button opens the branch's **public profile page** (`libraryDetail`, `/{slug}`), the page
where students book seats.

- One branch: a direct link.
- More branches: a dropdown of every branch page, the open branch first and marked "Current".

Branches without a slug are left out.

## Student selections (Settings → Student selections)

`AchieverController`, model `LibraryAchiever`, table `library_achievers` (library-wide, no branch scope). It holds
photo, name, exam, rank / status, year, and a show / hide switch. Photos go in `public/upload/achievers`.

The public page of every branch shows the live ones as **Our selections**: newest year first, up to 24. The page
also gets an "N selections" tag and a Selections tab.

## DB

Migrations `2026_12_06_000005_add_seo_fields_to_library_settings`, `000006_add_google_profile_url_to_branches`, `000007_create_library_achievers_table`; live SQL sections 6–8. The sidebar menu "Student selections"
is item 3 of the after-deploy file.
