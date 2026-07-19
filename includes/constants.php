<?php

// Database Constants for Posts
define('DB_SERVER', '127.0.0.1');
define('DB_USER', 'fortedsx');
define('DB_PASS', 'lopollopol');
define('DB_NAME', 'core_framework');

// Database Constants For Media
define('DB_SERVER_MEDIA', '127.0.0.1');
define('DB_USER_MEDIA', 'fortedsx');
define('DB_PASS_MEDIA', 'lopollopol');
define('DB_NAME_MEDIA', 'core_framework');

// Database Constants For Submission
define('DB_SERVER_SUBMIT', '127.0.0.1');
define('DB_USER_SUBMIT', 'fortedsx');
define('DB_PASS_SUBMIT', 'lopollopol');
define('DB_NAME_SUBMIT', 'core_framework');

// Database Constants For Submission
define('DB_SERVER_USERS', '127.0.0.1');
define('DB_USER_USERS', 'fortedsx');
define('DB_PASS_USERS', 'lopollopol');
define('DB_NAME_USERS', 'core_framework');

// Image Construction constants
define('THUMBNAIL_SIZE', 200);
define('ADJUSTED_SIZE', 700);
define('AVATAR_SIZE', 70);
define('JPEG_GIF_QUALITY', 94);
define('PNG_QUALITY', 9);

define('THUMBNAIL_PIC_LOCATION', 'pictures/smallpic/');
define('NORMAL_PIC_LOCATION', 'pictures/normalpic/');
define('ADJUSTED_PIC_LOCATION', 'pictures/adjustedpic/');
define('BLOG_PIC_LOCATION', 'pictures/blogpic/');
define('AVATAR_PIC_LOCATION', 'pictures/avatarpic/');
define('TEMP_PIC_LOCATION', 'pictures/temppic/');

define('DEFAULT_TIME_ZONE', 'America/New_York');
define('DEFAULT_TIME', date("Y-m-d H:i:sa"));
define('TIME_ZONE_PREFIX', ' EST');

define('ID_LENGTH', '47');
define('FILE_NAME_LENGTH', '51');

define('PICTURES_PER_PAGE', '16'); //16
define('PICTURES_PER_ROW', '4');//4
define('PAGE_PADDING', '3');
define('COMMENTS_PER_ROW', '5');//4

// Maximun Character Lengths
define('MAX_LENGTH_TITLE', '100');
define('MAX_LENGTH_CONTENT', '2000');
define('MAX_LENGTH_IMG_DESCRIPTION', '500');
define('MAX_LENGTH_TAGS', '200');
define('MAX_LENGTH_DATE', '25');
define('MAX_LENGTH_IP', '15');
define('MAX_LENGTH_COMMENT', '250');
define('MAX_LENGTH_CATEGORY', '250');
define('MAX_LENGTH_SELECTION', '1');
define('MAX_LENGTH_SUBMISSION_TYPE', '8');
define('MAX_LENGTH_SEARCH_TAGS', '10');

define('ROOT', 'http://127.0.0.1/coreFramework/');
define('DEFAULT_REDIRECT', ROOT . '/login.php');
define('SITE_NAME', 'DEFAULT');
define('SITE_DESCRIPTION', 'DEFAULT');
define('SITE_TITLE', 'DEFAULT');
define('PADDED_PASSWORD_FRONT', 'AsXq25GnjDsP');
define('PADDED_PASSWORD_BACK', 'M048H78mn5jd');

define('MAX_LENGTH_USER', '40'); 
define('MAX_LENGTH_EMAIL', '200'); 
define('MAX_LENGTH_QA', '100'); 
define('MAX_LENGTH_ACTIVATION', '75'); 
define('WAIT_TIME', '10'); 

define('ALLOW_GUEST', true);
define('REQUIRE_ACTIVATION', false);

define('MAX_LENGTH_ABOUT_ME', '1500');
define('MAX_LENGTH_SIGNATURE' , '300');



?>