<?php
/**
 * Header FGNHQ — Hello Child
 * [FGNHQ_HEADER_FILE] Logo sx + ricerca centro + utente dx (modal)
 */
if ( ! defined( 'ABSPATH' ) ) exit;

$is_logged    = is_user_logged_in();
$current_user = $is_logged ? wp_get_current_user() : null;
$user_email   = $is_logged ? $current_user->user_email : '';
$user_name    = $is_logged ? trim($current_user->first_name . ' ' . $current_user->last_name) : '';
$user_initial = $is_logged ? strtoupper(mb_substr($current_user->display_name ?: $current_user->user_login, 0, 1, 'UTF-8')) : '';
$avatar_id    = $is_logged ? (int) get_user_meta( get_current_user_id(), 'fgnhq_profile_image_id', true ) : 0;
$avatar_url   = $avatar_id ? wp_get_attachment_image_url( $avatar_id, 'thumbnail' ) : '';
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
  <meta charset="<?php bloginfo('charset'); ?>">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<header id="fgnhq-header" class="fgnhq-header">
  <div class="fgnhq-header__inner">

    <!-- LOGO -->
    <div class="fgnhq-header__left">
      <a class="fgnhq-logo-link" href="<?php echo esc_url( home_url('/') ); ?>" aria-label="Vai alla Home">
        <img
          id="fgnhqLogoFallback"
          class="fgnhq-logo-fallback"
          src="<?php echo esc_url( get_stylesheet_directory_uri() . '/assets/img/borbone_pattina_preview_from_xy_4x.png' ); ?>"
          alt="Logo FGNHQ"
          style="height:44px;width:auto;display:inline-block;">
        <canvas id="fgnhqLogoCanvas" width="240" height="64" class="fgnhq-logo-canvas" role="img" aria-label="Logo FGNHQ"></canvas>
      </a>
    </div>

    <!-- SEARCH -->
    <div class="fgnhq-header__center">
      <form class="fgnhq-search" role="search" method="get" action="<?php echo esc_url( home_url('/') ); ?>">
        <label for="fgnhq-search-input" class="screen-reader-text">Cerca</label>
        <input
          id="fgnhq-search-input"
          class="fgnhq-search__input"
          type="search"
          name="s"
          value="<?php echo esc_attr( get_search_query() ); ?>"
          placeholder="Cerca…"
          aria-label="Cerca nel sito">
        <button class="fgnhq-search__btn" type="submit" aria-label="Invia ricerca">🔎</button>
      </form>
    </div>

    <!-- USER -->
    <div class="fgnhq-header__right">
      <?php if ( ! $is_logged ) : ?>
        <a class="fgnhq-login-link" href="<?php echo esc_url( wp_login_url( home_url('/') ) ); ?>">Accedi</a>
      <?php else: ?>
        <button class="fgnhq-user-btn" id="fgnhqUserBtn" aria-haspopup="true" aria-expanded="false" aria-controls="fgnhqUserMenu">
          <?php if ( $avatar_url ) : ?>
            <img src="<?php echo esc_url( $avatar_url ); ?>" alt="Avatar" class="fgnhq-user-avatar"/>
          <?php else: ?>
            <span class="fgnhq-user-initial"><?php echo esc_html( $user_initial ); ?></span>
          <?php endif; ?>
        </button>

        <div class="fgnhq-user-menu" id="fgnhqUserMenu" hidden>
          <div class="fgnhq-user-menu__inner">
            <div class="fgnhq-user-email"><?php echo esc_html( $user_email ); ?></div>
            <div class="fgnhq-user-photo">
              <button id="fgnhqChangePhoto" class="fgnhq-btn-small" type="button">
                <?php if ( $avatar_url ) : ?>
                  <img src="<?php echo esc_url( $avatar_url ); ?>" alt="Foto profilo" class="fgnhq-user-photo__img"/>
                <?php else: ?>
                  <span class="fgnhq-user-photo__placeholder">Carica immagine</span>
                <?php endif; ?>
              </button>
            </div>
            <div class="fgnhq-user-greet">Ciao <?php echo esc_html( $user_name ?: $current_user->display_name ); ?></div>
            <nav class="fgnhq-user-links">
              <a href="<?php echo esc_url( home_url('/profilo/ordini/') ); ?>">Ordini</a>
              <a href="<?php echo esc_url( home_url('/profilo/destinazione-merce/') ); ?>">Destinazione merci</a>
              <a href="<?php echo esc_url( home_url('/profilo/sicurezza/') ); ?>">Sicurezza</a>
              <a href="<?php echo esc_url( home_url('/profilo/supporto/') ); ?>">Supporto</a>
            </nav>
            <div class="fgnhq-user-footer">
              <a href="<?php echo esc_url( home_url('/privacy/') ); ?>">Privacy</a> –
              <a href="<?php echo esc_url( home_url('/termini/') ); ?>">Termini</a> –
              <a href="<?php echo esc_url( wp_logout_url( home_url('/') ) ); ?>">Esci</a>
            </div>
          </div>
        </div>
      <?php endif; ?>
    </div>

  </div>
</header>
<div id="content" class="site-content">