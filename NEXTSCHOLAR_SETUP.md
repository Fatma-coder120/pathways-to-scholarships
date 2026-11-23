# Pathways to Scholarships local setup and theme troubleshooting

1. Extract the `pathways-to-scholarships` folder directly inside XAMPP `htdocs`.
2. Start Apache and MySQL, then visit `http://localhost/pathways-to-scholarships/index.php`.
3. The shared header now calculates its asset URL from the actual project directory. Renaming the folder or putting it under another folder will no longer break the stylesheet, logo, or shared navigation links.
4. Hard refresh the browser (Cmd+Shift+R on Mac) to clear cached CSS.
5. If the theme is still missing, open the CSS and logo directly in your browser by adding `/css/style.css` and `/images/pathways-logo.svg` to your actual project URL. Both should load.
6. This ZIP does not include your local database. Keep your existing `config/config.php` database settings if your installation uses different credentials.
