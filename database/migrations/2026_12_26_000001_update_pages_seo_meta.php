<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * SEO: one host (libraro.in) in every page canonical/og/schema, and new homepage
 * title, description, og/twitter tags and schema. Same values as
 * database/live-sql/2026_12_26_seo_pages_meta.sql (for phpMyAdmin on live).
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['canonical', 'meta_og', 'page_schema'] as $column) {
            DB::table('pages')->update([
                $column => DB::raw("REPLACE(REPLACE(`{$column}`, 'https://www.libraro.in', 'https://libraro.in'), 'http://www.libraro.in', 'https://libraro.in')"),
            ]);
        }

        DB::table('pages')->where('route', 'about-us')->update([
            'page_schema' => DB::raw("REPLACE(`page_schema`, '\"https://libraro.in/about\"', '\"https://libraro.in/about-us\"')"),
        ]);
        DB::table('pages')->where('route', 'contact-us')->update([
            'page_schema' => DB::raw("REPLACE(`page_schema`, '\"https://libraro.in/contact\"', '\"https://libraro.in/contact-us\"')"),
        ]);

        DB::table('pages')->where('route', '/')->update([
            'meta_title' => 'Library Management Software for Study Libraries & Reading Rooms | Libraro',
            'meta_description' => 'Libraro is library management software for study libraries and reading rooms in India: seat booking, QR attendance, fee collection, WhatsApp reminders and reports in one app. Free demo.',
            'canonical' => 'https://libraro.in/',
            'meta_og' => '<meta property="og:type" content="website" />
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
            'page_schema' => '<script type="application/ld+json">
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
</script>',
        ]);
    }

    public function down(): void
    {
        DB::table('pages')->where('route', '/')->update([
            'meta_title' => 'Libraro: India’s #1 Library Management Software | Smart & Efficient',
            'meta_description' => 'Libraro is an all-in-one library management solution designed for seamless seat booking, allotment, payment handling, and complete automation of public libraries. Elevate efficiency, reduce manual work, and streamline library operations effortlessly!',
            'canonical' => 'https://www.libraro.in/',
            'meta_og' => '<meta property="og:title" content="Libraro: India’s #1 Library Management Software | Smart & Efficient" />
<meta property="og:description" content="library management software, best library management system, public library automation, seat booking system, library seat allotment, digital library management, online library software, library automation tool, book management system, smart library solution, library payment management, library scheduling software, book my seat, library pro software, library manager India, cloud-based library system." />
<meta property="og:url" content="https://www.libraro.in/" />
<meta property="og:image" content="https://www.libraro.in/public/img/libraro.svg" />',
            'page_schema' => '<script type="application/ld+json">
    {
      "@context": "https://schema.org",
      "@graph": [
        {
          "@type": "Organization",
          "name": "Libraro",
          "url": "https://libraro.in",
          "logo": "	https://www.libraro.in/public/img/libraro.svg",
          "sameAs": [
            "https://www.instagram.com/libraro.in/",
            "https://www.facebook.com/libraro.in"
          ]
        },
        {
            "@context": "https://schema.org",
            "@type": "SoftwareApplication",
            "name": "Libraro",
            "url": "https://www.libraro.in",
            "image": "https://www.libraro.in/public/img/libraro.svg",
            "description": "Libraro is a powerful online library management software designed for library owners to manage seat bookings, monthly reminders, expenses, and track profits easily.",
            "applicationCategory": "Library Management Software",
            "operatingSystem": "Web",
            "aggregateRating": {
              "@type": "AggregateRating",
              "ratingValue": "4.8",
              "reviewCount": "256"
            },
            "offers": {
              "@type": "Offer",
              "price": "200",
              "priceCurrency": "INR"
            },
            "potentialAction": {
            "@type": "SearchAction",
            "target": "https://libraro.in/search?q={search_term_string}",
            "query-input": "required name=search_term_string"
          }
        }
      ]
    }
    </script>',
        ]);

        DB::table('pages')->where('route', 'about-us')->update([
            'page_schema' => DB::raw("REPLACE(`page_schema`, '\"https://libraro.in/about-us\"', '\"https://libraro.in/about\"')"),
        ]);
        DB::table('pages')->where('route', 'contact-us')->update([
            'page_schema' => DB::raw("REPLACE(`page_schema`, '\"https://libraro.in/contact-us\"', '\"https://libraro.in/contact\"')"),
        ]);
        DB::table('pages')->where('route', '!=', '/')->update([
            'canonical' => DB::raw("REPLACE(`canonical`, 'https://libraro.in', 'https://www.libraro.in')"),
        ]);
    }
};
