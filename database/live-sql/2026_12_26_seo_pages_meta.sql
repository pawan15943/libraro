-- SEO: one host (libraro.in) in every page canonical / og / schema, plus the new
-- homepage title, description, og + twitter tags and schema.
-- Same values as database/migrations/2026_12_26_000001_update_pages_seo_meta.php.
-- Re-runnable: running it again changes nothing.

UPDATE pages SET
    canonical   = REPLACE(REPLACE(canonical,   'https://www.libraro.in', 'https://libraro.in'), 'http://www.libraro.in', 'https://libraro.in'),
    meta_og     = REPLACE(REPLACE(meta_og,     'https://www.libraro.in', 'https://libraro.in'), 'http://www.libraro.in', 'https://libraro.in'),
    page_schema = REPLACE(REPLACE(page_schema, 'https://www.libraro.in', 'https://libraro.in'), 'http://www.libraro.in', 'https://libraro.in');

UPDATE pages SET page_schema = REPLACE(page_schema, '"https://libraro.in/about"', '"https://libraro.in/about-us"') WHERE route = 'about-us';
UPDATE pages SET page_schema = REPLACE(page_schema, '"https://libraro.in/contact"', '"https://libraro.in/contact-us"') WHERE route = 'contact-us';

UPDATE pages SET
    meta_title       = 'Library Management Software for Study Libraries & Reading Rooms | Libraro',
    meta_description = 'Libraro is library management software for study libraries and reading rooms in India: seat booking, QR attendance, fee collection, WhatsApp reminders and reports in one app. Free demo.',
    canonical        = 'https://libraro.in/',
    meta_og          = '<meta property="og:type" content="website" />
<meta property="og:site_name" content="Libraro" />
<meta property="og:title" content="Library Management Software for Study Libraries &amp; Reading Rooms | Libraro" />
<meta property="og:description" content="Libraro is library management software for study libraries and reading rooms in India: seat booking, QR attendance, fee collection, WhatsApp reminders and reports in one app. Free demo." />
<meta property="og:url" content="https://libraro.in/" />
<meta property="og:image" content="https://libraro.in/public/img/og-libraro.png" />
<meta property="og:image:width" content="1200" />
<meta property="og:image:height" content="630" />
<meta name="twitter:card" content="summary_large_image" />
<meta name="twitter:title" content="Library Management Software for Study Libraries &amp; Reading Rooms | Libraro" />
<meta name="twitter:description" content="Libraro is library management software for study libraries and reading rooms in India: seat booking, QR attendance, fee collection, WhatsApp reminders and reports in one app. Free demo." />
<meta name="twitter:image" content="https://libraro.in/public/img/og-libraro.png" />',
    page_schema      = '<script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@graph": [
    {
      "@type": "Organization",
      "name": "Libraro",
      "url": "https://libraro.in/",
      "logo": "https://libraro.in/public/img/libraro.svg",
      "sameAs": [
        "https://www.instagram.com/libraro.in/",
        "https://www.facebook.com/libraro.in"
      ]
    },
    {
      "@type": "SoftwareApplication",
      "name": "Libraro",
      "url": "https://libraro.in/",
      "image": "https://libraro.in/public/img/libraro.svg",
      "description": "Libraro is a powerful online library management software designed for library owners to manage seat bookings, monthly reminders, expenses, and track profits easily.",
      "applicationCategory": "Library Management Software",
      "operatingSystem": "Web",
      "offers": {
        "@type": "Offer",
        "price": "49",
        "priceCurrency": "INR"
      }
    }
  ]
}
</script>'
WHERE route = '/';
