package sifak

import com.kms.katalon.core.annotation.Keyword
import com.kms.katalon.core.webui.keyword.WebUiBuiltInKeywords as WebUI
import com.kms.katalon.core.webui.driver.DriverFactory
import com.kms.katalon.core.util.KeywordUtil
import internal.GlobalVariable as G
import org.openqa.selenium.By
import org.openqa.selenium.JavascriptExecutor
import org.openqa.selenium.StaleElementReferenceException

class Panel {
    private static void until(String message, Closure condition) {
        long end = System.currentTimeMillis() + 25000
        while (System.currentTimeMillis() < end) {
            try {
                if (condition.call()) return
            } catch (StaleElementReferenceException ignored) {
                // Livewire mengganti elemen saat navigasi.
            }
            Thread.sleep(250)
        }
        throw new IllegalStateException(message)
    }

    @Keyword
    void check(String id, String role, String path, String op) {
        def homes = [M:'/mahasiswa', D:'/dosen', K:'/pimpinan', A:'/admin', P:'/admin', B:'/mahasiswa']
        def users = [M:G.USER_MHS_A, D:G.USER_DOSEN_A, K:G.USER_KAPRODI_A,
                     A:G.USER_ADMIN_A, P:G.USER_SUPERADMIN, B:G.USER_MHS_B]
        String origin = (role == 'P' ? G.URL_PLATFORM.replaceFirst('/admin/?$', '') :
                         role == 'B' ? G.URL_TENANT_B : G.URL_TENANT_A).replaceFirst('/+$','')
        String other = G.URL_TENANT_B.replaceFirst('/+$','')
        def required = role == 'G' ? [] : [users[role], G.PASSWORD_UJI]
        if (op == 'isolate') required.addAll([G.ID_MHS_B, G.NAMA_MHS_B])
        if (op == 'audit') required.add(G.ID_LOG_A)
        if (required.any { !it || it.startsWith('ISI-') || it.contains('belum.ada') }) {
            KeywordUtil.markFailedAndStop('BLOCKED ' + id + ' - lengkapi profil sebelum uji')
            return
        }
        if (op == 'cross') assert origin != other
        path = path.replace('{ID_MHS_B}', G.ID_MHS_B).replace('{ID_LOG_A}', G.ID_LOG_A)
        WebUI.openBrowser('')
        try {
            def driver = DriverFactory.getWebDriver()
            def visible = { String css -> driver.findElements(By.cssSelector(css)).find { it.isDisplayed() } }
            def at = { String url -> driver.currentUrl.split('[?#]')[0].replaceFirst('/+$','') == url }
            def login = { String host ->
                until('Form login tidak tampil pada ' + host) {
                    at(host + '/admin/login') && visible('form input[type=email]') && visible('form input[type=password]')
                }
            }
            def panel = { String url ->
                until('Panel tidak tampil pada ' + url) {
                    at(url) && visible('main') && visible('.fi-topbar, .fi-sidebar') && !visible('form input[type=password]')
                }
            }
            if (op == 'guest') {
                driver.get(origin + path)
                login(origin)
                return
            }
            driver.get(origin + '/admin/login')
            login(origin)
            visible('form input[type=email]').sendKeys(users[role].toString())
            visible('form input[type=password]').sendKeys(G.PASSWORD_UJI.toString())
            visible('form button[type=submit]').click()
            String home = origin + homes[role]
            panel(home)
            if (op == 'home') return
            if (op == 'cross') {
                driver.get(other + '/mahasiswa')
                login(other)
                return
            }
            String target = origin + path
            def response = ((JavascriptExecutor)driver).executeAsyncScript("""
                const [url,marker,done] = arguments;
                fetch(url,{credentials:'same-origin',cache:'no-store'}).then(async r=>{
                  const raw=await r.text();
                  const doc=new DOMParser().parseFromString(raw,'text/html');
                  done({code:r.status,url:r.url,redirect:r.redirected,
                        table:!!doc.querySelector('.fi-ta-table, .fi-ta-ctn'),
                        leak:!!marker && (raw.includes(marker)||doc.body.textContent.includes(marker))});
                }).catch(()=>done({code:0}));
            """,target,op == 'isolate' ? G.NAMA_MHS_B : '')
            KeywordUtil.logInfo(id + ' HTTP ' + response.code + ' ' + response.url)
            if (op == 'redirect') {
                assert response.redirect && response.code == 200 && response.url.replaceFirst('/+$','') == home
                driver.get(target)
                panel(home)
            } else if (op in ['deny','isolate']) {
                def codes = op == 'deny' ? [403] : [403,404]
                assert !response.redirect && codes.contains(response.code as int) && !response.table && !response.leak
            } else {
                assert response.code == 200 && !response.redirect
                driver.get(target)
                panel(target)
                if (op == 'audit') {
                    until('Detail audit tidak muncul') { visible('main .fi-in, main .fi-fo-component-ctn, main .fi-fo-field-wrp') }
                    def changes = driver.findElements(By.cssSelector('main a, main button')).any {
                        it.isDisplayed() && ((it.text + ' ' + it.getAttribute('aria-label')) =~ /(?i)\b(edit|ubah|delete|hapus|sunting)\b/ || (it.getAttribute('href') ?: '').endsWith('/edit'))
                    }
                    assert !changes
                } else {
                    until('Tabel tidak tampil') { visible('main .fi-ta-ctn, main .fi-ta-table') }
                }
            }
        } finally {
            WebUI.closeBrowser()
        }
    }
}
