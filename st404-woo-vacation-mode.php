<?php
/**
 * Plugin Name: ST404 - WooCommerce Vacation Mode
 * Description: Bloque provisoirement les commandes WooCommerce en remplaçant la page de checkout par un message personnalisé, et affiche ce message sur le panier. Compatible checkout classique & checkout en blocs (Store API).
 * Author: Le Studio 404
 * Author URI: https://lestudio404.fr
 * Version: 1.5.0
 * License: GPL-2.0+
 * Text Domain: st404-woo-vacation-mode
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Plugin Update Checker - Mises à jour automatiques depuis GitHub
 */
require_once __DIR__ . '/plugin-update-checker-loader.php';

if ( ! class_exists( 'ST404_WC_Vacation_Mode' ) ) :

class ST404_WC_Vacation_Mode {

    const OPTION_ENABLED = 'st404_wc_vacation_enabled';
    const OPTION_MESSAGE = 'st404_wc_vacation_message';

    /**
     * Constructeur : on accroche les hooks.
     */
    public function __construct() {
        add_action( 'plugins_loaded', array( $this, 'check_woocommerce' ) );
    }

    /**
     * Vérifie si WooCommerce est actif, sinon ne fait rien.
     */
    public function check_woocommerce() {
        if ( ! class_exists( 'WooCommerce' ) ) {
            return;
        }

        // Admin.
        add_action( 'admin_menu', array( $this, 'add_admin_menu' ) );

        // FRONT : message sur le panier.
        add_action( 'woocommerce_before_cart', array( $this, 'display_message_on_cart' ), 1 );

        // FRONT : remplacement total du contenu de la page de checkout.
        add_filter( 'the_content', array( $this, 'maybe_replace_checkout_content' ), 9999 );

        // FRONT : sécurité supplémentaire pour le checkout classique (si jamais un autre template l’appelle).
        add_action( 'woocommerce_checkout_process', array( $this, 'block_checkout_process_classic' ), 1 );
    }

    /**
     * Ajoute un sous-menu dans WooCommerce pour les réglages du mode vacances.
     */
    public function add_admin_menu() {
        add_submenu_page(
            'woocommerce',
            __( 'Mode vacances', 'st404-woo-vacation-mode' ),
            __( 'Mode vacances', 'st404-woo-vacation-mode' ),
            'manage_woocommerce',
            'st404-wc-vacation-mode',
            array( $this, 'render_settings_page' )
        );
    }

    /**
     * Indique si le mode vacances est activé.
     *
     * @return bool
     */
    public static function is_vacation_enabled() {
        $enabled = get_option( self::OPTION_ENABLED, 'no' );
        return ( $enabled === 'yes' );
    }

    /**
     * Récupère le message personnalisé ou un message par défaut.
     *
     * @return string
     */
    public static function get_vacation_message() {
        $default = __( 'Les commandes sont temporairement désactivées pendant notre période de congés. Merci de revenir nous voir très bientôt.', 'st404-woo-vacation-mode' );
        $message = get_option( self::OPTION_MESSAGE, $default );

        if ( empty( $message ) ) {
            $message = $default;
        }

        return $message;
    }

    /**
     * Affiche le message sur la page panier.
     */
    public function display_message_on_cart() {
        if ( ! self::is_vacation_enabled() ) {
            return;
        }

        if ( function_exists( 'wc_print_notice' ) ) {
            wc_print_notice( wp_kses_post( self::get_vacation_message() ), 'notice' );
        }
    }

    /**
     * Bloque la création de la commande avec le checkout "classique" (filet de sécurité).
     */
    public function block_checkout_process_classic() {
        if ( ! self::is_vacation_enabled() ) {
            return;
        }

        if ( function_exists( 'wc_add_notice' ) ) {
            wc_add_notice( wp_kses_post( self::get_vacation_message() ), 'error' );
        }
    }

    /**
     * Remplace entièrement le contenu de la page de checkout par un message
     * lorsque le mode vacances est activé.
     *
     * Cela neutralise le formulaire de commande, les moyens de paiement,
     * y compris les boutons Apple Pay / Google Pay affichés sur la page de checkout.
     */
    public function maybe_replace_checkout_content( $content ) {

        // Si le mode vacances n'est pas activé, on ne touche à rien.
        if ( ! self::is_vacation_enabled() ) {
            return $content;
        }

        // On ne s'intéresse qu'au front.
        if ( is_admin() ) {
            return $content;
        }

        if ( ! function_exists( 'is_checkout' ) || ! is_checkout() ) {
            return $content;
        }

        // On laisse la page "Commande reçue" et la page de paiement d'une commande existante.
        if ( function_exists( 'is_order_received_page' ) && is_order_received_page() ) {
            return $content;
        }

        if ( function_exists( 'is_wc_endpoint_url' ) && is_wc_endpoint_url( 'order-pay' ) ) {
            return $content;
        }

        // À ce stade : on est sur la page de checkout, pendant les vacances.
        $message = self::get_vacation_message();

        $html  = '<div class="st404-vacation-wrap" style="margin:30px auto;max-width:960px;">';
        $html .= '<div class="st404-vacation-message" style="padding:20px 24px;border:2px solid #e2401c;background:#fff5f5;border-radius:4px;">';
        $html .= '<h2 style="margin-top:0;margin-bottom:10px;font-size:22px;">' . esc_html__( 'Boutique en pause', 'st404-woo-vacation-mode' ) . '</h2>';
        $html .= wpautop( wp_kses_post( $message ) );
        $html .= '</div>';
        $html .= '</div>';

        return $html;
    }

    /**
     * Affiche la page de réglages dans l’admin WooCommerce.
     */
    public function render_settings_page() {

        // Traitement du formulaire.
        if (
            isset( $_POST['st404_wc_vacation_nonce'] )
            && wp_verify_nonce(
                sanitize_text_field( wp_unslash( $_POST['st404_wc_vacation_nonce'] ) ),
                'st404_wc_vacation_save_settings'
            )
            && current_user_can( 'manage_woocommerce' )
        ) {

            // Checkbox activée ou non.
            $enabled = isset( $_POST['st404_wc_vacation_enabled'] ) ? 'yes' : 'no';
            update_option( self::OPTION_ENABLED, $enabled );

            // Message personnalisé.
            $message = isset( $_POST['st404_wc_vacation_message'] )
                ? wp_kses_post( wp_unslash( $_POST['st404_wc_vacation_message'] ) )
                : '';
            update_option( self::OPTION_MESSAGE, $message );

            echo '<div class="updated notice is-dismissible"><p>' . esc_html__( 'Réglages enregistrés.', 'st404-woo-vacation-mode' ) . '</p></div>';
        }

        $enabled = self::is_vacation_enabled();
        $message = self::get_vacation_message();
        ?>

        <div class="wrap">
            <h1><?php esc_html_e( 'WooCommerce - Mode vacances', 'st404-woo-vacation-mode' ); ?></h1>

            <div class="st404-vacation-docs" style="background: #f0f6fc; border-left: 4px solid #2271b1; padding: 15px 20px; margin: 20px 0;">
                <h2 style="margin-top: 0;"><?php esc_html_e( 'Mode d\'emploi', 'st404-woo-vacation-mode' ); ?></h2>
                <h3><?php esc_html_e( 'Comment utiliser le mode vacances ?', 'st404-woo-vacation-mode' ); ?></h3>
                <ol style="margin-left: 20px;">
                    <li><strong><?php esc_html_e( 'Activer le mode vacances :', 'st404-woo-vacation-mode' ); ?></strong> <?php esc_html_e( 'Cochez la case "Activer le mode vacances" ci-dessous.', 'st404-woo-vacation-mode' ); ?></li>
                    <li><strong><?php esc_html_e( 'Personnaliser le message :', 'st404-woo-vacation-mode' ); ?></strong> <?php esc_html_e( 'Rédigez un message clair expliquant pourquoi la boutique est fermée (congés, maintenance, etc.).', 'st404-woo-vacation-mode' ); ?></li>
                    <li><strong><?php esc_html_e( 'Enregistrer :', 'st404-woo-vacation-mode' ); ?></strong> <?php esc_html_e( 'Cliquez sur "Enregistrer les modifications".', 'st404-woo-vacation-mode' ); ?></li>
                </ol>

                <h3><?php esc_html_e( 'Que se passe-t-il quand le mode vacances est activé ?', 'st404-woo-vacation-mode' ); ?></h3>
                <ul style="margin-left: 20px;">
                    <li><?php esc_html_e( 'La page de checkout est entièrement remplacée par votre message personnalisé.', 'st404-woo-vacation-mode' ); ?></li>
                    <li><?php esc_html_e( 'Aucune commande ne peut être finalisée, même via le checkout en blocs (Store API).', 'st404-woo-vacation-mode' ); ?></li>
                    <li><?php esc_html_e( 'Le message s\'affiche également sur la page panier pour informer les clients.', 'st404-woo-vacation-mode' ); ?></li>
                    <li><?php esc_html_e( 'Les commandes déjà passées et les pages de paiement existantes restent accessibles.', 'st404-woo-vacation-mode' ); ?></li>
                </ul>

                <h3><?php esc_html_e( 'Cas d\'usage', 'st404-woo-vacation-mode' ); ?></h3>
                <ul style="margin-left: 20px;">
                    <li><?php esc_html_e( 'Période de congés', 'st404-woo-vacation-mode' ); ?></li>
                    <li><?php esc_html_e( 'Maintenance programmée', 'st404-woo-vacation-mode' ); ?></li>
                    <li><?php esc_html_e( 'Rupture de stock temporaire', 'st404-woo-vacation-mode' ); ?></li>
                    <li><?php esc_html_e( 'Événement spécial nécessitant une pause des ventes', 'st404-woo-vacation-mode' ); ?></li>
                </ul>
            </div>

            <form method="post" action="">
                <?php wp_nonce_field( 'st404_wc_vacation_save_settings', 'st404_wc_vacation_nonce' ); ?>

                <table class="form-table">
                    <tbody>
                        <tr>
                            <th scope="row">
                                <label for="st404_wc_vacation_enabled">
                                    <?php esc_html_e( 'Activer le mode vacances', 'st404-woo-vacation-mode' ); ?>
                                </label>
                            </th>
                            <td>
                                <label>
                                    <input type="checkbox"
                                           id="st404_wc_vacation_enabled"
                                           name="st404_wc_vacation_enabled"
                                           <?php checked( $enabled ); ?> />
                                    <?php esc_html_e( 'Cocher pour bloquer toutes les commandes (checkout désactivé).', 'st404-woo-vacation-mode' ); ?>
                                </label>
                            </td>
                        </tr>

                        <tr>
                            <th scope="row">
                                <label for="st404_wc_vacation_message">
                                    <?php esc_html_e( 'Message affiché aux clients', 'st404-woo-vacation-mode' ); ?>
                                </label>
                            </th>
                            <td>
                                <textarea
                                    id="st404_wc_vacation_message"
                                    name="st404_wc_vacation_message"
                                    rows="6"
                                    cols="60"
                                    class="large-text"
                                ><?php echo esc_textarea( $message ); ?></textarea>
                                <p class="description">
                                    <?php esc_html_e( 'Ce message remplacera entièrement la page de checkout et sera affiché sur le panier. Expliquez par exemple que la boutique est fermée pour congés.', 'st404-woo-vacation-mode' ); ?>
                                </p>
                            </td>
                        </tr>
                    </tbody>
                </table>

                <?php submit_button( __( 'Enregistrer les modifications', 'st404-woo-vacation-mode' ) ); ?>
            </form>
        </div>

        <?php
    }
}

endif;

// Initialisation du plugin.
new ST404_WC_Vacation_Mode();

/**
 * 🔒 Blocage du checkout pour le Store API / Checkout en blocs.
 *
 * Même si une requête directe tente de créer une commande via l’API,
 * on la bloque ici si le mode vacances est activé.
 */
if ( ! function_exists( 'st404_wc_vacation_block_store_api_checkout' ) ) {

    /**
     * Empêche la finalisation de commande via le Store API si le mode vacances est activé.
     *
     * @param WC_Order        $order   L'objet commande.
     * @param WP_REST_Request $request La requête Store API.
     *
     * @throws WC_REST_Exception Si on veut bloquer la commande.
     */
    function st404_wc_vacation_block_store_api_checkout( $order, $request ) {
        if ( ! class_exists( 'ST404_WC_Vacation_Mode' ) ) {
            return;
        }

        if ( ! ST404_WC_Vacation_Mode::is_vacation_enabled() ) {
            return;
        }

        if ( class_exists( 'WC_REST_Exception' ) ) {
            throw new WC_REST_Exception(
                'st404_vacation_mode_enabled',
                ST404_WC_Vacation_Mode::get_vacation_message(),
                400
            );
        } else {
            // Fallback, au cas où.
            throw new Exception( ST404_WC_Vacation_Mode::get_vacation_message() );
        }
    }

    // Hook spécifique au checkout en blocs / Store API.
    add_action(
        'woocommerce_store_api_checkout_update_order_from_request',
        'st404_wc_vacation_block_store_api_checkout',
        10,
        2
    );
}