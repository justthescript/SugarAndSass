SUGAR & SASS MONTHLY FLAVORS v1.0.0

Shows the monthly flavor list (the flyer picture + a typed list) and a flavor photo gallery,
all managed from WordPress admin > Monthly Flavors (Editors and Administrators).

EACH MONTH (about 2 minutes)
1. WordPress admin > Monthly Flavors.
2. Set the Month.
3. "Choose or upload picture" > upload the new flavor list picture > "Use this picture".
   (Or paste a link to the picture in the box below it.)
4. Type the flavors, one per line, plus any "Also available" items (soups, chili, etc.).
5. Optional: link a Facebook/Instagram post and button text.
6. Save. The homepage and Specials page update immediately. Clear page cache if one is installed.

A yellow reminder appears on the Dashboard when the month has changed but the list hasn't.

PHOTO MATCHING
Flavor names that match a photo name in the gallery (section 3) automatically get a photo card.
Matching ignores capitals, spaces and punctuation. "Chili" matches "Bowl of Chili",
"Gluten Free Apple Cinnamon" falls back to "Apple Cinnamon". To add a photo for a new flavor,
click "Add photos", pick it from the Media Library and make sure its name matches the flavor.

SHORTCODES (the theme already places these)
[sass_monthly_flavors]                 flyer + list + photo cards. Options: limit="8" photos="no" heading="h1|h2|h3"
[sass_flavor_gallery]                  all flavor photos, this month's first and highlighted. Options: limit="12" badge="no"

DEVELOPER NOTES
- Option: sas_flavors_settings. Resolved gallery cached in transient sas_flavors_resolved (cleared on save).
- Action sas_flavors_saved fires after save (hook page-cache purges here).
- Filter sas_square_fallback_image is provided so Square Bridge items without a Square photo use a gallery photo.
- Defaults point at the owner's December 2026 uploads (wp-content/uploads/2026/12/...).
