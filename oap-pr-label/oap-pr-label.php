<?php
/**
 * Plugin Name: OAP PR Label
 * Plugin URI: https://aozoraiv.osaka
 * Description: 景品表示法のステマ規制対応。記事・固定ページに「広告/PR」表記を自動挿入します。表示位置・文言・対象・デザインを管理画面から設定可能。
 * Version: 1.0.0
 * Author: Aozora IV
 * License: GPL v2 or later
 * Text Domain: oap-pr-label
 *
 * 注意: 本プラグインは景品表示法（ステマ規制）への対応を補助するものですが、
 * 法令遵守を保証するものではありません。最終的な判断は消費者庁の最新情報や
 * 専門家にご確認ください。
 */

if (!defined('ABSPATH')) {
    exit;
}

define('OAPPR_VERSION', '1.0.0');
define('OAPPR_OPTION', 'oappr_settings');

class OAP_PR_Label {

    public function __construct() {
        add_action('admin_menu', array($this, 'register_admin_menu'));
        add_action('admin_init', array($this, 'register_settings'));

        // タイトル直下 / 本文位置への挿入
        add_filter('the_content', array($this, 'inject_into_content'), 5);

        // フロント用CSS
        add_action('wp_enqueue_scripts', array($this, 'enqueue_styles'));
    }

    /**
     * デフォルト設定
     */
    public static function get_defaults() {
        return array(
            'enabled'      => 1,
            'label_text'   => '本ページはプロモーションを含みます',
            'position'     => 'before_content', // before_content / after_content / both
            'target'       => 'all',            // all / post / affiliate / oap
            'style'        => 'subtle',          // subtle / badge
        );
    }

    public static function get_settings() {
        $saved = get_option(OAPPR_OPTION, array());
        return wp_parse_args($saved, self::get_defaults());
    }

    /**
     * 設定メニュー登録
     */
    public function register_admin_menu() {
        add_options_page(
            'PR表記設定',
            'PR表記（ステマ対策）',
            'manage_options',
            'oap-pr-label',
            array($this, 'render_settings_page')
        );
    }

    public function register_settings() {
        register_setting('oappr_group', OAPPR_OPTION, array($this, 'sanitize_settings'));
    }

    public function sanitize_settings($input) {
        $out = array();
        $out['enabled'] = !empty($input['enabled']) ? 1 : 0;
        $out['label_text'] = isset($input['label_text']) ? sanitize_text_field($input['label_text']) : '本ページはプロモーションを含みます';
        if ($out['label_text'] === '') {
            $out['label_text'] = '本ページはプロモーションを含みます';
        }

        $position = isset($input['position']) ? sanitize_key($input['position']) : 'before_content';
        $out['position'] = in_array($position, array('before_content', 'after_content', 'both'), true) ? $position : 'before_content';

        $target = isset($input['target']) ? sanitize_key($input['target']) : 'all';
        $out['target'] = in_array($target, array('all', 'post', 'affiliate', 'oap'), true) ? $target : 'all';

        $style = isset($input['style']) ? sanitize_key($input['style']) : 'subtle';
        $out['style'] = in_array($style, array('subtle', 'badge'), true) ? $style : 'subtle';

        return $out;
    }

    /**
     * 設定画面
     */
    public function render_settings_page() {
        $s = self::get_settings();
        ?>
        <div class="wrap">
            <h1>PR表記設定（ステマ規制対策）</h1>
            <p>景品表示法のステルスマーケティング規制に対応するため、記事や固定ページに「広告/PR」表記を自動で挿入します。</p>
            <div style="background:#fff8e5; border-left:4px solid #ffba00; padding:10px 14px; margin:12px 0; max-width:760px;">
                <strong>ご注意:</strong> 本プラグインは対応を補助するツールであり、法令遵守を保証するものではありません。最終的な表記内容・位置の妥当性は、消費者庁の最新情報や専門家にご確認ください。
            </div>

            <form method="post" action="options.php">
                <?php settings_fields('oappr_group'); ?>
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row">PR表記を有効化</th>
                        <td>
                            <label>
                                <input type="checkbox" name="<?php echo OAPPR_OPTION; ?>[enabled]" value="1" <?php checked($s['enabled'], 1); ?>>
                                PR表記を自動挿入する
                            </label>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="oappr_label_text">表記テキスト</label></th>
                        <td>
                            <input type="text" id="oappr_label_text" name="<?php echo OAPPR_OPTION; ?>[label_text]"
                                   value="<?php echo esc_attr($s['label_text']); ?>" class="large-text">
                            <p class="description">例: <code>本ページはプロモーションを含みます</code> / <code>広告</code> / <code>PR</code> / <code>アフィリエイト広告を利用しています</code></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">表示位置</th>
                        <td>
                            <label style="display:block; margin-bottom:4px;">
                                <input type="radio" name="<?php echo OAPPR_OPTION; ?>[position]" value="before_content" <?php checked($s['position'], 'before_content'); ?>>
                                記事冒頭（タイトル直下・本文の先頭）<span style="color:#888;">推奨</span>
                            </label>
                            <label style="display:block; margin-bottom:4px;">
                                <input type="radio" name="<?php echo OAPPR_OPTION; ?>[position]" value="after_content" <?php checked($s['position'], 'after_content'); ?>>
                                記事末尾
                            </label>
                            <label style="display:block;">
                                <input type="radio" name="<?php echo OAPPR_OPTION; ?>[position]" value="both" <?php checked($s['position'], 'both'); ?>>
                                冒頭と末尾の両方
                            </label>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">対象</th>
                        <td>
                            <label style="display:block; margin-bottom:4px;">
                                <input type="radio" name="<?php echo OAPPR_OPTION; ?>[target]" value="all" <?php checked($s['target'], 'all'); ?>>
                                すべての投稿・固定ページ<span style="color:#888;">推奨</span>
                            </label>
                            <label style="display:block; margin-bottom:4px;">
                                <input type="radio" name="<?php echo OAPPR_OPTION; ?>[target]" value="post" <?php checked($s['target'], 'post'); ?>>
                                投稿（記事）のみ
                            </label>
                            <label style="display:block; margin-bottom:4px;">
                                <input type="radio" name="<?php echo OAPPR_OPTION; ?>[target]" value="affiliate" <?php checked($s['target'], 'affiliate'); ?>>
                                アフィリエイトリンクを含む記事のみ（自動判定）
                            </label>
                            <label style="display:block;">
                                <input type="radio" name="<?php echo OAPPR_OPTION; ?>[target]" value="oap" <?php checked($s['target'], 'oap'); ?>>
                                OAP生成記事のみ
                            </label>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">デザイン</th>
                        <td>
                            <label style="display:block; margin-bottom:4px;">
                                <input type="radio" name="<?php echo OAPPR_OPTION; ?>[style]" value="subtle" <?php checked($s['style'], 'subtle'); ?>>
                                控えめ（小さいグレー文字）<span style="color:#888;">推奨</span>
                            </label>
                            <label style="display:block;">
                                <input type="radio" name="<?php echo OAPPR_OPTION; ?>[style]" value="badge" <?php checked($s['style'], 'badge'); ?>>
                                バッジ風（背景色付きラベル）
                            </label>
                        </td>
                    </tr>
                </table>

                <h2>プレビュー</h2>
                <div style="background:#fff; border:1px solid #ddd; border-radius:6px; padding:16px; max-width:600px;">
                    <p style="font-size:20px; font-weight:bold; margin:0 0 8px;">記事タイトルの例</p>
                    <?php echo $this->build_label_html($s, true); ?>
                    <p style="color:#444; margin:8px 0 0;">ここから記事本文が始まります……</p>
                </div>

                <?php submit_button(); ?>
            </form>
        </div>
        <?php
    }

    /**
     * 対象ページか判定
     */
    private function should_inject($post_id, $content) {
        $s = self::get_settings();
        if (empty($s['enabled'])) return false;
        if (!is_singular()) return false;
        if (!in_the_loop() || !is_main_query()) return false;

        $post = get_post($post_id);
        if (!$post) return false;

        switch ($s['target']) {
            case 'post':
                return ($post->post_type === 'post');
            case 'affiliate':
                // アフィリエイトリンクを含むか簡易判定
                return $this->looks_like_affiliate($content);
            case 'oap':
                return (bool) get_post_meta($post_id, '_oap_content_id', true);
            case 'all':
            default:
                return in_array($post->post_type, array('post', 'page'), true);
        }
    }

    /**
     * アフィリエイトリンクっぽいか簡易判定
     */
    private function looks_like_affiliate($content) {
        $patterns = array(
            'al.dmm.co.jp', 'al.dmm.com', 'affiliate.dmm',
            'a8.net', 'px.a8.net',
            'rakuten.co.jp/gold', 'hb.afl.rakuten',
            'amazon.co.jp', 'amzn.to', 'tag=',
            'moshimo', 'af.moshimo', 'valuecommerce', 'ck.jp.ap',
            'accesstrade', 'rcm-fe.amazon',
        );
        foreach ($patterns as $p) {
            if (stripos($content, $p) !== false) return true;
        }
        return false;
    }

    /**
     * 表記HTMLを生成
     */
    private function build_label_html($settings, $is_preview = false) {
        $text = esc_html($settings['label_text']);
        $style_class = ($settings['style'] === 'badge') ? 'oappr-label--badge' : 'oappr-label--subtle';
        return '<div class="oappr-label ' . esc_attr($style_class) . '"><span class="oappr-label-text">' . $text . '</span></div>';
    }

    /**
     * 本文に挿入
     */
    public function inject_into_content($content) {
        $post_id = get_the_ID();
        if (!$this->should_inject($post_id, $content)) {
            return $content;
        }

        $s = self::get_settings();
        $label = $this->build_label_html($s);

        $position = $s['position'];
        if ($position === 'before_content') {
            return $label . $content;
        } elseif ($position === 'after_content') {
            return $content . $label;
        } elseif ($position === 'both') {
            return $label . $content . $label;
        }
        return $content;
    }

    /**
     * フロント用CSS（インライン出力）
     */
    public function enqueue_styles() {
        $css = '
        .oappr-label {
            margin: 0 0 16px;
        }
        .oappr-label--subtle .oappr-label-text {
            display: inline-block;
            font-size: 11px;
            color: #999;
            letter-spacing: 0.05em;
        }
        .oappr-label--badge .oappr-label-text {
            display: inline-block;
            font-size: 11px;
            color: #6b6b6b;
            background: #f0f0f0;
            border: 1px solid #e0e0e0;
            border-radius: 4px;
            padding: 3px 10px;
            letter-spacing: 0.05em;
        }
        /* スキン別の調整 */
        .oap-skin-dark .oappr-label--subtle .oappr-label-text { color: #888; }
        .oap-skin-dark .oappr-label--badge .oappr-label-text {
            color: #bbb; background: #1f1f25; border-color: #2a2a30;
        }
        .oap-skin-fluffy .oappr-label--badge .oappr-label-text {
            color: #9a6478; background: #fff0f8; border-color: #f6dce8;
        }
        .oap-skin-pop .oappr-label--badge .oappr-label-text {
            color: #5a7a8a; background: #f4faff; border-color: #d6ebfa;
        }
        ';
        wp_register_style('oappr-inline', false);
        wp_enqueue_style('oappr-inline');
        wp_add_inline_style('oappr-inline', $css);
    }
}

new OAP_PR_Label();
