-- =====================================================================
-- Blogs: "7-day trial" -> "7-day refund policy" (Libraro has no trial;
-- it offers a 7-day no-questions-asked refund policy).
-- Run AFTER 2026_12_27_blog_seo_rewrite.sql and
-- 2026_12_27_about_page_and_top5_blog.sql. Safe to re-run (REPLACE only).
-- Competitor facts (e.g. Librify 30-day trial) and the generic
-- "Free trial of a paid app" table row are intentionally left unchanged.
-- =====================================================================
SET NAMES utf8mb4;

UPDATE `blogs` SET `page_content` = REPLACE(`page_content`, '<li>7-day trial before you pay</li>', '<li>7-day no-questions-asked refund policy</li>');
UPDATE `blogs` SET `page_content` = REPLACE(`page_content`, 'free demo, free setup and a 7-day trial before you pay.', 'free demo, free setup and a 7-day refund policy.');
UPDATE `blogs` SET `page_content` = REPLACE(`page_content`, 'free demo, free setup and a 7-day trial', 'free demo, free setup and a 7-day refund policy');
UPDATE `blogs` SET `page_content` = REPLACE(`page_content`, '<td>No (7-day trial)</td>', '<td>No (7-day refund policy)</td>');
UPDATE `blogs` SET `page_content` = REPLACE(`page_content`, 'You pay from the first month after the 7-day trial, although the yearly Basic plan costs only ₹499.', 'You pay from the first month (with a 7-day refund policy), although the yearly Basic plan costs only ₹499.');
UPDATE `blogs` SET `page_content` = REPLACE(`page_content`, 'starts at ₹49 a month with a 7-day trial.', 'starts at ₹49 a month with a 7-day refund policy.');
UPDATE `blogs` SET `page_content` = REPLACE(`page_content`, '<strong>Free trial with your own data.</strong> A 7-day trial with your real students tells you more than any brochure.', '<strong>A demo with your own data.</strong> A free demo with your real students tells you more than any brochure, and a refund policy lowers your risk.');
UPDATE `blogs` SET `page_content` = REPLACE(`page_content`, 'try it with your real data during the trial.', 'try it with your real data before you commit.');
UPDATE `blogs` SET `page_content` = REPLACE(`page_content`, 'try the software with your own students during a trial to see your own numbers.', 'try the software with your own students to see your own numbers.');
UPDATE `blogs` SET `page_content` = REPLACE(`page_content`, '<strong>Skipping the trial with real data.</strong>', '<strong>Skipping a test with real data.</strong>');
-- Old draft blog #4 (301 -> #7, not public) kept consistent too
UPDATE `blogs` SET `page_content` = REPLACE(`page_content`, '✔ 7 days trial', '✔ 7 days refund policy');
