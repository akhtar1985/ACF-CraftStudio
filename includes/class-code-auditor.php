<?php
/**
 * Static theme code scanner + slug/rewrite validator.
 *
 * @package ACF_CraftStudio
 */
if (!defined('ABSPATH')) { exit; }

class ACFCS_Code_Auditor {
    private $assets;
    private $scan_ctx = array('file_all'=>false,'lines'=>array());
    public function __construct($assets=null){ $this->assets=$assets?:new ACFCS_Asset_Manager(); }

    private function rel($p){ return $this->assets->relative_theme_path($p); }

    /**
     * Canonical mapping from Auditor toolbar checkbox groups to rule slugs.
     *
     * @return array<string, string[]>
     */
    public function rule_map() {
        return array(
            'query_posts' => array( 'query_posts' ),
            'reset'       => array( 'missing-reset-postdata' ),
            'unbounded'   => array( 'unbounded-query' ),
            'no_found'    => array( 'missing-no-found-rows' ),
            'echo'        => array( 'unescaped-output', 'wrong-escaper-context', 'unsanitized-input', 'debug-output' ),
            'deprecated'  => array( 'deprecated-query-arg', 'deprecated-get-page-by-title', 'removed-create-function', 'removed-each', 'removed-mysql', 'flush-rewrite' ),
            'security'    => array(
                'deregister-jquery',
                'eval',
                'unserialize-input',
                'unserialize-variable',
                'extract-usage',
                'dynamic-include',
                'dynamic-unlink',
                'dynamic-file-write',
                'dynamic-read',
                'sleep-usage',
                'form-without-nonce',
                'missing-nonce-hint',
                'redirect-without-exit',
                'missing-abspath-guard',
                'unprepared-sql',
                'ajax-without-nonce',
            ),
        );
    }

    /**
     * Diff current issues against the saved audit baseline.
     * Baseline items are stored as "rule|file|line" strings in the option
     * `acfcs_audit_baseline` (same format the Auditor UI uses).
     *
     * @param array $issues Scan issues (each with rule/file/line).
     * @return array{has_baseline:bool,new:array,resolved:array,new_count:int,resolved_count:int}
     */
    public function baseline_diff($issues){
        $baseline=get_option('acfcs_audit_baseline',null);
        $out=array('has_baseline'=>false,'new'=>array(),'resolved'=>array(),'new_count'=>0,'resolved_count'=>0);
        if(!is_array($baseline)||empty($baseline['items'])||!is_array($baseline['items'])) return $out;
        $cur=array();
        foreach((array)$issues as $i){ $cur[]=(string)($i['rule']??'').'|'.(string)($i['file']??'').'|'.(int)($i['line']??0); }
        $out['has_baseline']=true;
        $out['new']=array_values(array_diff($cur,$baseline['items']));
        $out['resolved']=array_values(array_diff($baseline['items'],$cur));
        $out['new_count']=count($out['new']);
        $out['resolved_count']=count($out['resolved']);
        return $out;
    }

    /** Scan active theme PHP files for risky patterns. */
    public function scan_theme($limit=500){
        $listing=$this->assets->theme_php_files($limit);
        $issues=array();
        foreach($listing['files'] as $file){
            $c=@file_get_contents($file); if($c===false) continue; // phpcs:ignore
            $this->scan_ctx=$this->build_suppression($c);
            $this->scan_contents($file,$c,$issues);
            $this->scan_ctx=array('file_all'=>false,'lines'=>array());
        }
        // sort critical first then file
        $sev=array('critical'=>0,'warning'=>1,'notice'=>2);
        usort($issues,function($a,$b) use($sev){ $d=($sev[$a['severity']]??9)-($sev[$b['severity']]??9); return $d!==0?$d:strnatcmp($a['file'].':'.$a['line'],$b['file'].':'.$b['line']); });
        return array('files'=>$listing['files'],'count'=>count($listing['files']),'limited'=>$listing['limited'],'issues'=>$issues,
            'summary'=>array('critical'=>count(array_filter($issues,function($i){return $i['severity']==='critical';})),
                             'warning'=>count(array_filter($issues,function($i){return $i['severity']==='warning';})),
                             'notice'=>count(array_filter($issues,function($i){return $i['severity']==='notice';}))));
    }

    private function add(&$issues,$sev,$rule,$file,$line,$msg,$code,$fix){
        // acfcs-ignore suppression (phpcs-style): file-level `acfcs-ignore-file`,
        // or line-scoped `acfcs-ignore [rule-slugs]` — see build_suppression().
        if(!empty($this->scan_ctx['file_all'])) return;
        $rl = isset($this->scan_ctx['lines'][$line]) ? $this->scan_ctx['lines'][$line] : null;
        if(true===$rl || (is_array($rl) && isset($rl[$rule]))) return;
        $issues[]=array('severity'=>$sev,'rule'=>$rule,'file'=>$this->rel($file),'line'=>$line,'message'=>$msg,'code'=>trim($code),'fix'=>trim($fix));
    }

    /**
     * Build the acfcs-ignore suppression map for one file's source.
     *
     * `acfcs-ignore-file` anywhere in a comment suppresses all findings.
     * `acfcs-ignore` on its own comment line suppresses the next line;
     * trailing after code it suppresses its own line. Optional rule slugs
     * scope it (e.g. `// acfcs-ignore unbounded-query, eval`); bare
     * `acfcs-ignore` suppresses every rule on the target line.
     *
     * @return array{file_all:bool,lines:array<int,true|array<string,bool>>}
     */
    private function build_suppression($c){
        $ctx = array('file_all'=>false,'lines'=>array());
        $lines = explode("\n", $c);
        foreach(token_get_all($c) as $tok){
            if(!is_array($tok) || !in_array($tok[0], array(T_COMMENT,T_DOC_COMMENT), true)) continue;
            if(false===stripos($tok[1],'acfcs-ignore')) continue;
            $start_line = $tok[2];
            if(false!==stripos($tok[1],'acfcs-ignore-file')){ $ctx['file_all']=true; continue; }
            $rules = array();
            if(preg_match('/acfcs-ignore(?!-file)\s*:?\s*([a-z0-9_-]+(?:\s*,\s*[a-z0-9_-]+)*)/i',$tok[1],$rm)){
                foreach(preg_split('/[\s,]+/',strtolower(trim($rm[1]))) as $r){
                    if(''!==$r && preg_match('/^[a-z0-9_-]+$/',$r)) $rules[$r]=true;
                }
            }
            $target = empty($rules) ? true : $rules;
            $srcline = isset($lines[$start_line-1]) ? $lines[$start_line-1] : '';
            $own_line = (bool) preg_match('/^\s*(?:\/\/|\/\*|\*)/',$srcline);
            $target_line = $own_line ? $start_line + 1 : $start_line;
            if(!isset($ctx['lines'][$target_line])) $ctx['lines'][$target_line]=array();
            if(true===$target){ $ctx['lines'][$target_line]=true; }
            elseif(is_array($ctx['lines'][$target_line])){ $ctx['lines'][$target_line]+=$rules; }
        }
        return $ctx;
    }
    private function line_of($c,$offset){ return substr_count(substr($c,0,$offset),"\n")+1; }
    private function line_text($c,$offset){
        $start=strrpos(substr($c,0,$offset),"\n"); $start=$start===false?0:$start+1;
        $end=strpos($c,"\n",$offset); $end=$end===false?strlen($c):$end;
        return substr($c,$start,$end-$start);
    }

    /**
     * Extract the inside of a parenthesised call starting at $open_pos
     * (position of '('), respecting strings and comments. Returns the
     * argument source, or '' when unbalanced. This replaces the old
     * fixed 700-char look-ahead, which could spill into following code.
     */
    private function extract_balanced($c,$open_pos){
        $len=strlen($c); $depth=0; $in_s=false; $in_d=false; $in_line=false; $in_block=false;
        for($i=$open_pos;$i<$len;$i++){
            $ch=$c[$i]; $next=($i+1<$len)?$c[$i+1]:'';
            if($in_line){ if($ch==="\n") $in_line=false; continue; }
            if($in_block){ if($ch==='*' && $next==='/'){ $in_block=false; $i++; } continue; }
            if($in_s){ if($ch==='\\'){ $i++; } elseif($ch==="'") $in_s=false; continue; }
            if($in_d){ if($ch==='\\'){ $i++; } elseif($ch==='"') $in_d=false; continue; }
            if($ch==='/' && $next==='/'){ $in_line=true; $i++; continue; }
            if($ch==='/' && $next==='*'){ $in_block=true; $i++; continue; }
            if($ch==="'"){ $in_s=true; continue; }
            if($ch==='"'){ $in_d=true; continue; }
            if($ch==='('){ $depth++; continue; }
            if($ch===')'){ $depth--; if($depth===0) return substr($c,$open_pos+1,$i-$open_pos-1); continue; }
        }
        return '';
    }

    /**
     * Token-based statement checks (superset of precision over line regexes):
     * - echo producing a variable / ACF field call without an escaping function
     *   in the same statement -> unescaped-output
     * - $_GET/$_POST/$_REQUEST/$_COOKIE without a sanitizer/cast in the same
     *   statement -> unsanitized-input
     * Statements are bounded by ';' at depth 0 (or close tag), so multi-line
     * statements and strings containing ';' are handled correctly.
     */
    private function scan_tokens($file,$c,&$issues){
        $raw = token_get_all($c);
        $toks = array(); $line = 1;
        foreach($raw as $t){
            if(is_array($t)){ $toks[] = array('id'=>$t[0],'text'=>$t[1],'line'=>$t[2]); $line = $t[2] + substr_count($t[1],"\n"); }
            else { $toks[] = array('id'=>null,'text'=>$t,'line'=>$line); }
        }
        $n = count($toks);
        $esc_names = static function($name){
            $name = strtolower($name);
            return (bool) preg_match('/^(esc_|wp_kses|wp_get_attachment_image|intval|absint|count$|home_url|get_template_directory_uri|get_stylesheet_directory_uri)/', $name);
        };
        // Statement range [start,end) in token indexes around index $i.
        $stmt = static function($i) use ($toks,$n){
            $s = $i;
            while($s > 0){ $p = $toks[$s-1]; if($p['text']===';' || $p['text']==='{' || $p['text']==='}' || $p['id']===T_OPEN_TAG) break; $s--; }
            $e = $i; $depth = 0;
            while($e < $n){
                $t = $toks[$e];
                if($t['text']==='(' || $t['text']==='[') $depth++;
                if($t['text']===')' || $t['text']===']') $depth--;
                if($depth===0 && ($t['text']===';' || $t['id']===T_CLOSE_TAG)) break;
                $e++;
            }
            return array($s,$e);
        };
        $src_of = static function($a,$b) use ($toks){
            $s = '';
            for($k=$a;$k<$b;$k++) $s .= $toks[$k]['text'];
            return trim(preg_replace('/\s+/',' ', $s));
        };

        // HTML attribute-context tracking across inline HTML tokens, so an
        // esc_html() used inside an attribute (which needs esc_attr/esc_url)
        // can be flagged as the wrong escaper for the context.
        $in_tag = false; $attr_quote = null; $after_eq = false; $attr_unquoted = false;
        for($i=0;$i<$n;$i++){
            $t = $toks[$i];
            if($t['id'] === T_INLINE_HTML){
                $txt = $t['text']; $tlen = strlen($txt);
                for($ci=0;$ci<$tlen;$ci++){
                    $ch = $txt[$ci];
                    if(!$in_tag){
                        if($ch==='<'){ $nx = ($ci+1<$tlen)?$txt[$ci+1]:''; if(ctype_alpha($nx) || $nx==='/' || $nx==='!') $in_tag = true; }
                        continue;
                    }
                    if(null !== $attr_quote){
                        if($ch === $attr_quote){ $attr_quote = null; $after_eq = false; }
                        continue;
                    }
                    if($attr_unquoted && (ctype_space($ch) || $ch==='>')) $attr_unquoted = false;
                    if($ch==='>'){ $in_tag = false; $after_eq = false; $attr_unquoted = false; continue; }
                    if($ch==='='){ $after_eq = true; continue; }
                    if($after_eq){
                        if($ch==='"' || $ch==="'"){ $attr_quote = $ch; $after_eq = false; }
                        elseif(!ctype_space($ch)){ $attr_unquoted = true; $after_eq = false; }
                    }
                }
                continue;
            }
            // --- echo statements (incl. short-echo <?= tags) ---
            if($t['id'] === T_ECHO || $t['id'] === T_OPEN_TAG_WITH_ECHO){
                list($s,$e) = $stmt($i);
                $has_var = false; $has_field = false; $has_esc = false; $has_esc_html = false; $has_attr_esc = false;
                for($k=$i+1;$k<$e;$k++){
                    $tk = $toks[$k];
                    if($tk['id'] === T_VARIABLE) $has_var = true;
                    if($tk['id'] === T_STRING){
                        $fn = strtolower($tk['text']);
                        if(in_array($fn, array('the_field','get_field','get_sub_field','the_sub_field'), true)) $has_field = true;
                        if($esc_names($fn)) $has_esc = true;
                        if('esc_html' === $fn) $has_esc_html = true;
                        if(in_array($fn, array('esc_attr','esc_url','esc_textarea'), true)) $has_attr_esc = true;
                    }
                }
                $in_attr_ctx = $in_tag && (null !== $attr_quote || $attr_unquoted || $after_eq);
                if(($has_var || $has_field) && !$has_esc){
                    $this->add($issues,'warning','unescaped-output',$file,$t['line'],'Possible unescaped output — verify esc_html/esc_attr/esc_url/wp_kses_post matches context.', substr($src_of($s,$e),0,180), 'echo esc_html( $value ); // choose escaper by context');
                } elseif($in_attr_ctx && $has_esc_html && !$has_attr_esc){
                    $this->add($issues,'warning','wrong-escaper-context',$file,$t['line'],'esc_html() inside an HTML attribute — use esc_attr() (esc_url() for href/src) for this context.', substr($src_of($s,$e),0,180), 'echo esc_attr( $value ); // esc_url() for links');
                }
            }
            // --- superglobals ---
            if($t['id'] === T_VARIABLE && in_array($t['text'], array('$_GET','$_POST','$_REQUEST','$_COOKIE','$_SERVER','$_FILES'), true)){
                list($s,$e) = $stmt($i);
                $sanitized = false;
                for($k=$s;$k<$e;$k++){
                    $tk = $toks[$k];
                    if($tk['id'] === T_INT_CAST || $tk['id'] === T_DOUBLE_CAST){ $sanitized = true; break; }
                    if($tk['id'] === T_STRING && preg_match('/^(sanitize_|esc_|absint$|intval$|wp_unslash$|wp_kses)/', strtolower($tk['text']))){ $sanitized = true; break; }
                }
                if(!$sanitized){
                    $this->add($issues,'warning','unsanitized-input',$file,$t['line'],'Superglobal used without visible sanitization in this statement.', substr($src_of($s,$e),0,180), 'echo esc_html( sanitize_text_field( wp_unslash($_GET[\'q\'] ?? \'\') ) );');
                }
            }
        }
    }

    private function scan_contents($file,$c,&$issues){
        $checks=array(
            array('/\bquery_posts\s*\(/','critical','query_posts','query_posts() breaks the main query and pagination.','query_posts(\'posts_per_page=5\')','new WP_Query(array(\'posts_per_page\'=>5,\'no_found_rows\'=>true))'),
            array('/posts_per_page\s*[\'"]?\s*=>\s*-1|posts_per_page\'\s*=>\s*-\s*1/','warning','unbounded-query','posts_per_page => -1 loads every record; cap it or paginate.','\'posts_per_page\' => -1','\'posts_per_page\' => 12, // or paginate'),
            array('/\bflush_rewrite_rules\s*\(/','warning','flush-rewrite','flush_rewrite_rules() outside an activation/init guard is expensive and can break permalinks.','flush_rewrite_rules();','// only on activation or via a manual "Flush" button, never on every init'),
            array('/\bwp_deregister_script\s*\(\s*[\'"]jquery/', 'critical','deregister-jquery','Never deregister core jQuery.','wp_deregister_script(\'jquery\')','// remove instead; wrap with jQuery(function($){...})'),
            array('/\beval\s*\(/','critical','eval','eval() executes arbitrary code.','eval($code)','// remove eval; use explicit conditionals'),
            array('/\bunserialize\s*\(\s*\$_(GET|POST|REQUEST|COOKIE)/','critical','unserialize-input','unserialize() on user input allows object injection.','unserialize($_GET[\'x\'])','json_decode( wp_unslash($_GET[\'x\']), true )'),
            array('/\bcreate_function\s*\(/','critical','removed-create-function','create_function() was removed in PHP 8.0 — this is a fatal error on modern PHP.','create_function(\'$a\', \'return $a;\')','static function ($a) { return $a; }'),
            array('/\beach\s*\(/','critical','removed-each','each() was removed in PHP 8.0 — use foreach instead.','while (list($k,$v) = each($arr))','foreach ($arr as $k => $v)'),
            array('/\bmysql_(query|connect|fetch|select_db|escape_string)\s*\(/','critical','removed-mysql','The mysql_* extension was removed in PHP 7.0 — use $wpdb/mysqli/PDO.','mysql_query($sql)','$wpdb->query($sql); // or a prepared mysqli/PDO statement'),
            array('/\bget_page_by_title\s*\(/','warning','deprecated-get-page-by-title','get_page_by_title() is deprecated since WP 6.2 and slow — query by title instead.','get_page_by_title(\'About\')','get_posts(array(\'title\' => \'About\', \'post_type\' => \'page\'))'),
            array('/\bextract\s*\(/','warning','extract-usage','extract() overwrites local variables with array keys — unexpected collisions and injection risk. Use explicit variables or array access.','extract($data);','$value = $data[\'key\'] ?? \'\'; // assign explicitly'),
            array('/\b(include|include_once|require|require_once)\s*\(?\s*\$[a-zA-Z_]/','warning','dynamic-include','Including a variable path risks local-file inclusion if the value is user-controlled. Resolve against an allowlist of theme/plugin paths.','include $path;','include get_stylesheet_directory() . \'/inc/file.php\'; // fixed theme path'),
            array('/\b(var_dump|print_r|dd)\s*\(/','warning','debug-output','Debug output (var_dump/print_r/dd) left in theme code leaks data to visitors. Remove it or gate behind WP_DEBUG/current_user_can.','var_dump($data);','if ( WP_DEBUG && current_user_can( \'manage_options\' ) ) { /* debug */ }'),
            array('/\bunlink\s*\(\s*\$[a-zA-Z_]/','warning','dynamic-unlink','Deleting a variable path risks removing unintended files if the value is user-controlled. Resolve against an allowlist (realpath prefix check).','unlink($path);','unlink( get_stylesheet_directory() . \'/cache/file.txt\' ); // fixed, allowlisted path'),
            array('/[\'"](showposts|caller_get_posts)[\'"]\s*=>/','warning','deprecated-query-arg','The showposts/caller_get_posts query args are deprecated or ignored by WP_Query — use posts_per_page.','\'showposts\' => 5','\'posts_per_page\' => 5'),
            array('/\bunserialize\s*\(\s*\$[a-zA-Z_]/','warning','unserialize-variable','unserialize() on a variable risks PHP object injection if the data is attacker-controlled. Prefer JSON, or verify HMAC/signature first.','unserialize($blob);','json_decode($blob, true); // store JSON instead'),
            array('/\b(sleep|usleep)\s*\(/','warning','sleep-usage','sleep()/usleep() blocks a PHP worker and slows the request — move delays to cron/queues, never page loads.','sleep(2);','wp_schedule_single_event( time() + 2, \'my_event\' ); // schedule instead of sleeping'),
            array('/\bfile_put_contents\s*\(\s*\$[a-zA-Z_]/','warning','dynamic-file-write','Writing to a variable path risks arbitrary file write if the value is user-controlled. Resolve against an allowlisted directory (realpath prefix check).','file_put_contents($path, $data);','file_put_contents( get_stylesheet_directory() . \'/cache/file.txt\', $data ); // fixed, allowlisted path'),
            array('/\breadfile\s*\(\s*\$[a-zA-Z_]/','warning','dynamic-read','Reading a variable path can expose arbitrary files if the value is user-controlled. Resolve against an allowlist (realpath prefix check).','readfile($download);','readfile( get_stylesheet_directory() . \'/downloads/file.pdf\' ); // fixed, allowlisted path'),
        );
        // Byte ranges occupied by strings/comments: regex hits inside them are
        // documentation or data, not executed code — never flag those.
        $excluded_ranges = array();
        $byte_pos = 0;
        foreach(token_get_all($c) as $tok){
            $tok_text = is_array($tok) ? $tok[1] : $tok;
            $tok_len = strlen($tok_text);
            if(is_array($tok) && in_array($tok[0], array(T_COMMENT,T_DOC_COMMENT,T_CONSTANT_ENCAPSED_STRING,T_ENCAPSED_AND_WHITESPACE), true)){
                $excluded_ranges[] = array($byte_pos, $byte_pos + $tok_len);
            }
            $byte_pos += $tok_len;
        }
        $in_excluded = static function($off) use ($excluded_ranges){
            foreach($excluded_ranges as $r){ if($off >= $r[0] && $off < $r[1]) return true; }
            return false;
        };

        foreach($checks as $ch){
            list($pat,$sev,$rule,$msg,$code,$fix)=$ch;
            if(preg_match_all($pat,$c,$m,PREG_OFFSET_CAPTURE)){
                foreach($m[0] as $hit){
                    // Quoted-key rules (showposts, posts_per_page -1) legitimately
                    // start inside their own key string — don't exclude those.
                    if($in_excluded($hit[1]) && !in_array($rule, array('deprecated-query-arg','unbounded-query'), true)) continue;
                    $line=$this->line_text($c,$hit[1]);
                    if(preg_match('/^\s*(?:\/\/|\*)/',$line)) continue;
                    $this->add($issues,$sev,$rule,$file,$this->line_of($c,$hit[1]),$msg,$line,$fix);
                }
            }
        }
        // PHP 8+ only features: fatal on hosts running PHP 7.4 (the plugin's
        // floor). Severity is version-aware — warning when THIS site would
        // break, notice when it merely limits portability.
        $php8_checks = array(
            array('/\bstr_contains\s*\(/', 80000, 'str_contains() (PHP 8.0)'),
            array('/\bstr_starts_with\s*\(/', 80000, 'str_starts_with() (PHP 8.0)'),
            array('/\bstr_ends_with\s*\(/', 80000, 'str_ends_with() (PHP 8.0)'),
            array('/\bmatch\s*\(/', 80000, 'match expression (PHP 8.0)'),
            array('/\?->/', 80000, 'nullsafe operator ?-> (PHP 8.0)'),
            array('/(?<![\w$])enum\s+[A-Za-z_]/', 80100, 'enum declaration (PHP 8.1)'),
            array('/(?<![\w$])readonly\s+[A-Za-z_\\\\]/', 80100, 'readonly property/class (PHP 8.1/8.2)'),
        );
        foreach($php8_checks as $pc){
            list($ppat,$min_php,$plabel)=$pc;
            if(!preg_match_all($ppat,$c,$m,PREG_OFFSET_CAPTURE)) continue;
            foreach($m[0] as $hit){
                $off=$hit[1]; if($in_excluded($off)) continue;
                $lt=$this->line_text($c,$off);
                if(preg_match('/^\s*(?:\/\/|\*)/',$lt)) continue;
                $sev = PHP_VERSION_ID < $min_php ? 'warning' : 'notice';
                $this->add($issues,$sev,'php8-feature',$file,$this->line_of($c,$off),
                    $plabel.' requires PHP '.number_format($min_php/10000,1).' — '.(PHP_VERSION_ID<$min_php?'this site runs PHP '.PHP_VERSION.', so this is a fatal error.':'fine on this host, but breaks on PHP 7.4 sites.'),
                    substr($lt,0,180),'// guard with function_exists()/version_compare(), or raise the theme\'s required PHP');
            }
        }

        // WP_Query checks: missing wp_reset_postdata, missing no_found_rows on non-paginated.
        // Arguments are extracted with balanced parentheses (strings/comments aware),
        // so checks only see this call's own args — no spill into following code.
        // Reset check inspects the segment from this query up to the next new WP_Query (or EOF)
        // so a single wp_reset_postdata() elsewhere in the file does not mask other loops.
        if(preg_match_all('/new\s+WP_Query\s*\(/',$c,$m,PREG_OFFSET_CAPTURE)){
            $qmatches = $m[0];
            $qcount   = count($qmatches);
            foreach($qmatches as $qidx => $hit){
                $off=$hit[1]; if($in_excluded($off)) continue;
                $line=$this->line_of($c,$off); $lt=$this->line_text($c,$off);
                if(preg_match('/^\s*(?:\/\/|\*)/',$lt)) continue;
                $open_pos = strpos($c,'(',$off);
                $args = false===$open_pos ? '' : $this->extract_balanced($c,$open_pos);
                $next_off = ($qidx + 1 < $qcount) ? $qmatches[$qidx + 1][1] : strlen($c);
                $segment  = substr($c, $off, $next_off - $off);
                $ids_only = preg_match("/['\"]fields['\"]\s*=>\s*['\"](ids|id=>parent)['\"]/", $args);
                $mutates_post = (bool) preg_match('/->the_post\s*\(|setup_postdata\s*\(/', $segment);
                $has_reset = (bool) preg_match('/wp_reset_postdata\s*\(/', $segment);
                if(!$has_reset && (!$ids_only || $mutates_post)){
                    $this->add($issues,'warning','missing-reset-postdata',$file,$line,'Secondary WP_Query without wp_reset_postdata() after this loop can corrupt global $post.',$lt,'wp_reset_postdata(); // after the loop');
                }
                // Variable args (new WP_Query($args)) can't be judged statically — skip.
                if(''===$args || false===strpos($args,'=>')) continue;
                $is_paginated = preg_match("/'(paged|offset)'\s*=>|\"(paged|offset)\"\s*=>|\\\$paged|get_query_var\s*\(\s*['\"]paged/",$args);
                $has_nfr = preg_match("/'no_found_rows'\s*=>\s*true\b|\"no_found_rows\"\s*=>\s*true\b/", $args);
                $has_all = preg_match("/'posts_per_page'\s*=>\s*-1\b|\"posts_per_page\"\s*=>\s*-1\b/", $args);
                if(!$is_paginated && !$has_nfr && !$has_all){
                    $this->add($issues,'notice','missing-no-found-rows',$file,$line,'Non-paginated WP_Query without no_found_rows => true pays for an extra COUNT query.',$lt,"'no_found_rows' => true");
                }
            }
        }
        // Unprepared $wpdb SQL queries (interpolating/concatenating variables without $wpdb->prepare()).
        if(preg_match_all('/\$wpdb\s*->\s*(query|get_results|get_var|get_row|get_col)\s*\(/',$c,$wm,PREG_OFFSET_CAPTURE)){
            foreach($wm[0] as $hit){
                $off=$hit[1]; if($in_excluded($off)) continue;
                $lt=$this->line_text($c,$off);
                if(preg_match('/^\s*(?:\/\/|\*)/',$lt)) continue;
                $open_pos=strpos($c,'(',$off);
                if(false===$open_pos) continue;
                $args=$this->extract_balanced($c,$open_pos);
                if(''===$args) continue;
                $has_prepare = (bool) preg_match('/->\s*prepare\s*\(/', $args);
                $has_var_sql = (bool) preg_match('/"[^"]*\$[a-zA-Z_]|(\.\s*\$[a-zA-Z_])|(\$[a-zA-Z_][a-zA-Z0-9_]*\s*\.)/', $args);
                if(!$has_prepare && $has_var_sql){
                    $this->add($issues,'critical','unprepared-sql',$file,$this->line_of($c,$off),'Direct $wpdb query with interpolated/concatenated variable without $wpdb->prepare() — SQL injection risk.',substr($lt,0,180),'$wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$wpdb->posts} WHERE ID = %d", $id ) );');
                }
            }
        }
        // AJAX / admin_post action hooks without a nonce verification call in the same file.
        if(preg_match_all('/add_action\s*\(\s*[\'"](wp_ajax_(?:nopriv_)?|admin_post_(?:nopriv_)?)([^\'"]+)[\'"]/',$c,$am,PREG_OFFSET_CAPTURE)){
            if(!preg_match('/wp_verify_nonce|check_admin_referer|check_ajax_referer/',$c)){
                foreach($am[0] as $hit){
                    $off=$hit[1]; if($in_excluded($off)) continue;
                    $lt=$this->line_text($c,$off);
                    if(preg_match('/^\s*(?:\/\/|\*)/',$lt)) continue;
                    $this->add($issues,'warning','ajax-without-nonce',$file,$this->line_of($c,$off),'AJAX/admin_post hook registered in a file with no nonce verification (check_ajax_referer / wp_verify_nonce).',substr($lt,0,180),'check_ajax_referer( \'my_nonce\', \'nonce\' );');
                }
            }
        }
        // Redirects without a following exit/die: execution continues after
        // the redirect, which defeats it and can leak output. Balanced-call
        // aware; only the *next* statement counts (skipping ';' and closing
        // braces) — a distant exit belongs elsewhere.
        $redirect_patterns = array(
            array('/\bwp_redirect\s*\(/', 'wp_redirect() without exit/die afterwards — code keeps running after the redirect.', 'wp_redirect( $url ); exit;'),
            array('/\bheader\s*\(\s*[\'"]\s*Location\s*:/i', 'header(Location:) without exit/die afterwards — code keeps running after the redirect.', 'header( \'Location: \' . $url ); exit;'),
        );
        foreach($redirect_patterns as $rp){
            list($rpat,$rmsg,$rfix) = $rp;
            if(!preg_match_all($rpat,$c,$m,PREG_OFFSET_CAPTURE)) continue;
            foreach($m[0] as $hit){
                $off=$hit[1];
                if($in_excluded($off)) continue;
                $lt=$this->line_text($c,$off);
                if(preg_match('/^\s*(?:\/\/|\*)/',$lt)) continue;
                $open_pos=strpos($c,'(',$off);
                if(false===$open_pos) continue;
                $args=$this->extract_balanced($c,$open_pos);
                $rest=ltrim(substr($c,$open_pos+strlen($args)+2,300)); // just past ')'
                while(''!==$rest && (';'===$rest[0] || '}'===$rest[0])){ $rest=ltrim(substr($rest,1)); }
                if(''===$rest || !preg_match('/^(exit|die|wp_die)\b/',$rest)){
                    $this->add($issues,'warning','redirect-without-exit',$file,$this->line_of($c,$off),$rmsg,$lt,$rfix);
                }
            }
        }

        // Direct-access guard: non-template files (inc/, functions.php) should
        // block direct web access. Templates are exempt by design.
        $norm_file = str_replace('\\','/',$file);
        if((false!==strpos($norm_file,'/inc/') || 'functions.php'===basename($norm_file))
            && !preg_match("/defined\\s*\\(\\s*['\"]ABSPATH['\"]\\s*\\)/",$c)){
            $this->add($issues,'notice','missing-abspath-guard',$file,1,'Non-template file without a defined(ABSPATH) direct-access guard.',$this->line_text($c,0),"defined( 'ABSPATH' ) || exit;");
        }

        // POST forms without a nonce field (CSRF). String/comment mentions excluded.
        if(preg_match_all('/<form\b[^>]*\bmethod\s*=\s*(?:"post"|\'post\'|post\b)/i',$c,$m,PREG_OFFSET_CAPTURE)){
            foreach($m[0] as $hit){
                $off=$hit[1];
                if($in_excluded($off)) continue;
                $seg=substr($c,$off,3000);
                $close_pos=strpos($seg,'</form>');
                if(false!==$close_pos) $seg=substr($seg,0,$close_pos);
                if(!preg_match('/wp_nonce_field|check_admin_referer|check_ajax_referer|wp_verify_nonce/',$seg)){
                    $lt=$this->line_text($c,$off);
                    $this->add($issues,'warning','form-without-nonce',$file,$this->line_of($c,$off),'POST form without wp_nonce_field() — submissions cannot be verified (CSRF risk).',substr($lt,0,180),'wp_nonce_field( \'my_action\' ); // inside the form');
                }
            }
        }

        // Token-based statement checks: unescaped echo + unsanitized superglobals.
        $this->scan_tokens($file,$c,$issues);
        // $_POST forms without nonce hint (ignore comments/strings).
        if(preg_match_all('/\$_POST\b/',$c,$pm,PREG_OFFSET_CAPTURE) && !preg_match('/wp_verify_nonce|check_admin_referer|check_ajax_referer/',$c)){
            foreach($pm[0] as $phit){
                if($in_excluded($phit[1])) continue;
                $this->add($issues,'warning','missing-nonce-hint',$file,$this->line_of($c,$phit[1]),'File reads $_POST without wp_verify_nonce()/check_admin_referer() in the same file.','$_POST','wp_verify_nonce( sanitize_text_field(wp_unslash($_POST[\'_wpnonce\']??\'\')), \'action\' )');
                break;
            }
        }
    }

    /**
     * Collect register_post_type/register_taxonomy slugs declared in active theme files.
     *
     * @return array{post_types:array<string,string>,taxonomies:array<string,string>}
     */
    private function theme_registered_slugs() {
        static $cache = null;
        if (null !== $cache) return $cache;
        $cache = array('post_types' => array(), 'taxonomies' => array());
        $listing = $this->assets->theme_php_files(300);
        foreach ($listing['files'] as $f) {
            $src = @file_get_contents($f); // phpcs:ignore
            if (!is_string($src) || '' === $src) continue;
            if (preg_match_all('/\bregister_post_type\s*\(\s*[\'"]([a-z0-9_\-]+)[\'"]/i', $src, $m)) {
                foreach ($m[1] as $s) { $cache['post_types'][strtolower($s)] = $this->rel($f); }
            }
            if (preg_match_all('/\bregister_taxonomy\s*\(\s*[\'"]([a-z0-9_\-]+)[\'"]/i', $src, $m)) {
                foreach ($m[1] as $s) { $cache['taxonomies'][strtolower($s)] = $this->rel($f); }
            }
        }
        return $cache;
    }

    /** Validate CPT/taxonomy/rewrite slugs. */
    public function validate_slug($slug,$kind='post_type',$check_collisions=false){
        $slug=trim((string)$slug); $issues=array();
        $reserved=array('post','page','attachment','revision','nav_menu_item','custom_css','customize_changeset','oembed_cache','user_request','wp_block','wp_template','wp_template_part','wp_global_styles','wp_navigation','action','author','order','theme','items','download');
        if($kind==='taxonomy') $reserved=array_merge($reserved,array('category','post_tag','post_format','link_category'));
        if($slug==='') $issues[]=array('severity'=>'critical','message'=>'Slug is empty.');
        if(strlen($slug)>20 && $kind==='post_type') $issues[]=array('severity'=>'warning','message'=>'Post type slugs over 20 characters are truncated by WordPress — keep it short.');
        if(strlen($slug)>32 && $kind==='taxonomy') $issues[]=array('severity'=>'warning','message'=>'Taxonomy slug exceeds 32 characters.');
        if(preg_match('/[^a-z0-9_-]/',$slug)) $issues[]=array('severity'=>'critical','message'=>'Invalid characters: use only lowercase letters, numbers, hyphens and underscores.');
        if(preg_match('/^[0-9_-]+$/',$slug)) $issues[]=array('severity'=>'warning','message'=>'Slug should start with a letter.');
        if(strpos($slug,'wp_')===0) $issues[]=array('severity'=>'warning','message'=>'Slugs starting with wp_ are reserved for core.');
        if(in_array($slug,$reserved,true)) $issues[]=array('severity'=>'critical','message'=>'"'.$slug.'" is a reserved WordPress slug.');
        if($kind==='rewrite'){
            if(strlen($slug)>100) $issues[]=array('severity'=>'warning','message'=>'Rewrite slug is very long; check regex conflicts.');
            if(strpos($slug,'%')!==false) $issues[]=array('severity'=>'notice','message'=>'Rewrite slug contains a %-placeholder — ensure it matches a registered query var.');
        }
        if($check_collisions && ''!==$slug && !preg_match('/[^a-z0-9_-]/',$slug)){
            if(function_exists('get_page_by_path')){
                $existing = get_page_by_path($slug, OBJECT, array('page', 'post'));
                if($existing){
                    $issues[]=array('severity'=>'warning','message'=>sprintf('Collides with existing %1$s "%2$s" (/%3$s/).', $existing->post_type, $existing->post_title, $slug));
                }
            }
            global $wp_rewrite;
            if($wp_rewrite && !empty($wp_rewrite->rules) && is_array($wp_rewrite->rules)){
                $rx = '#^\^?' . preg_quote($slug, '#') . '(?:/|\$|\(|\?)#';
                foreach(array_keys($wp_rewrite->rules) as $rule_pat){
                    if(preg_match($rx, (string)$rule_pat)){
                        $issues[]=array('severity'=>'notice','message'=>'Matches existing rewrite rule: '.$rule_pat);
                        break;
                    }
                }
            }
            $theme_slugs = $this->theme_registered_slugs();
            if('post_type'===$kind && isset($theme_slugs['post_types'][$slug])){
                $issues[]=array('severity'=>'notice','message'=>'Already registered via register_post_type() in '.$theme_slugs['post_types'][$slug]);
            } elseif('taxonomy'===$kind && isset($theme_slugs['taxonomies'][$slug])){
                $issues[]=array('severity'=>'notice','message'=>'Already registered via register_taxonomy() in '.$theme_slugs['taxonomies'][$slug]);
            }
        }
        return array('slug'=>$slug,'kind'=>$kind,'valid'=>empty(array_filter($issues,function($i){return $i['severity']==='critical';})),'issues'=>$issues);
    }

    /** Audit runtime CPTs/taxonomies on this site. */
    public function audit_registered(){
        $out=array('post_types'=>array(),'taxonomies'=>array());
        global $wp_post_types,$wp_taxonomies;
        foreach((array)$wp_post_types as $k=>$pt){
            if(!$pt->public && !$pt->show_ui) continue;
            $v=$this->validate_slug($k,'post_type');
            $v['label']=$pt->label??$k; $v['rewrite']=isset($pt->rewrite['slug'])?$pt->rewrite['slug']:null;
            if($v['rewrite'] && $v['rewrite']!==$k){ $rv=$this->validate_slug($v['rewrite'],'rewrite'); if(!empty($rv['issues'])){ $v['issues']=array_merge($v['issues'],$rv['issues']); $v['valid']=false; } }
            $out['post_types'][]=$v;
        }
        foreach((array)$wp_taxonomies as $k=>$tx){
            $v=$this->validate_slug($k,'taxonomy'); $v['label']=$tx->label??$k;
            $v['rewrite']=isset($tx->rewrite['slug'])?$tx->rewrite['slug']:null;
            if($v['rewrite'] && $v['rewrite']!==$k){ $rv=$this->validate_slug($v['rewrite'],'rewrite'); if(!empty($rv['issues'])){ $v['issues']=array_merge($v['issues'],$rv['issues']); $v['valid']=false; } }
            $out['taxonomies'][]=$v;
        }
        return $out;
    }
}
