<!DOCTYPE html>
<html lang="id">

<head>

    <?php
    require_once __DIR__ . '/guard.php';
    require_once __DIR__ . '/helpers.php';

    if (!isset($pageTitle)) {
        $pageTitle = "CampusHub";
    }

    ?>

    <meta charset="UTF-8">

    <meta http-equiv="X-UA-Compatible" content="IE=edge">

    <meta name="viewport"
        content="width=device-width, initial-scale=1.0">

    <title><?= \CampusHub\Core\View::escape((string) $pageTitle) ?></title>

    <meta
        name="description"
        content="CampusHub - Campus Organization & Event Management System">

    <meta
        name="author"
        content="CampusHub">

    <!-- Favicon -->

    <link
        rel="icon"
        href="/public/assets/images/logo.png">

    <!-- Font Awesome -->

    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">

    <!-- Fonts (self-hosted) -->

    <link rel="stylesheet" href="/public/assets/css/fonts.css">

    <!-- UI Kit -->

    <link
        rel="stylesheet"
        href="/public/assets/css/style.css">

    <!-- Page CSS -->

    <?php

    if (isset($pageCSS)) {

        if (is_array($pageCSS)) {
            foreach ($pageCSS as $css) {
                echo '<link rel="stylesheet" href="/public/assets/css/' . $css . '">';
            }
        } else {
            echo '<link rel="stylesheet" href="/public/assets/css/' . $pageCSS . '">';
        }
    }

    // One theme for every role portal, loaded last so it wins.
    $cssList = is_array($pageCSS ?? null) ? $pageCSS : [(string) ($pageCSS ?? '')];
    if (in_array('dashboard-portals.css', $cssList, true)) {
        echo '<link rel="stylesheet" href="/public/assets/css/theme.css">';
        echo '<link rel="stylesheet" href="/public/assets/css/campus-kit.css">';
    }

    ?>

</head>