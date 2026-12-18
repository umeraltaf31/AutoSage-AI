<?php
// AutoSage AI settings.

// Database. 'sqlite' needs no setup. For MySQL, create a database in your hosting panel,
// change the driver to 'mysql' and fill in the four lines below it.
const DB_DRIVER = 'sqlite';
const DB_FILE   = __DIR__ . '/../data/store-56aca803d33b918c.sqlite';
const DB_HOST   = 'localhost';
const DB_NAME   = '';
const DB_USER   = '';
const DB_PASS   = '';

// Needed once, on setup.php, to create the admin account.
const SETUP_KEY = 'CHANGE_ME_SETUP_KEY';

// Reminder emails. Run cron.php?key=... once a day from your hosting panel.
const CRON_KEY  = 'CHANGE_ME_CRON_KEY';
const MAIL_FROM = '';   // for example reminders@yourdomain.com. Leave empty to keep emails off.

const CURRENCY  = 'Rs';
const TIMEZONE  = 'Asia/Karachi';
