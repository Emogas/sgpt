<?php

/**
 * ============================================================
 * SGPT - SecurityHeaders.php
 * ============================================================
 * Middleware que aplica cabeçalhos HTTP de segurança a todos
 * os pedidos da aplicação.
 *
 * Chamado uma única vez em index.php antes do dispatch:
 *   SecurityHeaders::apply();
 *
 * Cabeçalhos aplicados e o que protegem:
 *
 *   X-Frame-Options: DENY
 *     → Impede que a página seja carregada num <iframe>.
 *       Protege contra ataques Clickjacking onde um site
 *       malicioso sobrepõe um iframe invisível da nossa app.
 *
 *   X-Content-Type-Options: nosniff
 *     → Impede que o browser "adivinhe" o tipo de conteúdo
 *       (MIME sniffing). Garante que um ficheiro .txt nunca
 *       seja interpretado como JavaScript, por exemplo.
 *
 *   X-XSS-Protection: 1; mode=block
 *     → Ativa o filtro XSS embutido em browsers mais antigos.
 *       Nos browsers modernos, o CSP substitui esta proteção.
 *
 *   Content-Security-Policy (CSP)
 *     → Define de onde podem vir scripts, estilos, fontes e
 *       imagens. Previne injeção de scripts externos maliciosos.
 *     → 'unsafe-inline' é necessário para os estilos/scripts
 *       inline existentes. Numa versão futura seria ideal usar
 *       nonces para eliminar 'unsafe-inline'.
 * ============================================================
 */

namespace App\Middleware;

class SecurityHeaders
{
    /**
     * Aplica todos os cabeçalhos de segurança HTTP.
     * Deve ser chamado antes de qualquer output HTML ou JSON.
     */
    public static function apply(): void
    {
        // Bloquear incorporação da app em iframes externos (anti-Clickjacking)
        header("X-Frame-Options: DENY");

        // Forçar o browser a respeitar o Content-Type declarado
        header("X-Content-Type-Options: nosniff");

        // Filtro XSS legado (útil para IE/Edge antigos)
        header("X-XSS-Protection: 1; mode=block");

        // Política de Segurança de Conteúdo:
        //   default-src 'self'         → Por omissão, só recursos do próprio domínio
        //   script-src  ...cdn...      → Scripts permitidos: nosso domínio + CDNs usados
        //   style-src   ...fonts...    → Estilos: nosso domínio + Google Fonts + DHTMLX
        //   font-src    ...gstatic...  → Fontes: nosso domínio + Google Fonts CDN
        //   img-src     'self' data:   → Imagens: nosso domínio + data URIs (base64)
        //   object-src  'none'         → Bloquear Flash, Java Applets, etc.
        //   frame-ancestors 'none'     → Reforça X-Frame-Options nos browsers modernos
        header(
            "Content-Security-Policy: " .
            "default-src 'self'; " .
            "script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://cdn.dhtmlx.com; " .
            "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdn.dhtmlx.com; " .
            "font-src 'self' https://fonts.gstatic.com; " .
            "img-src 'self' data:; " .
            "object-src 'none'; " .
            "frame-ancestors 'none';"
        );
    }
}
