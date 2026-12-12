	package sifak

import com.kms.katalon.core.model.FailureHandling
import com.kms.katalon.core.testobject.ConditionType
import com.kms.katalon.core.testobject.RequestObject
import com.kms.katalon.core.testobject.ResponseObject
import com.kms.katalon.core.testobject.RestRequestObjectBuilder
import com.kms.katalon.core.testobject.TestObject
import com.kms.katalon.core.testobject.TestObjectProperty
import com.kms.katalon.core.webservice.keyword.WSBuiltInKeywords as WS
import com.kms.katalon.core.webui.keyword.WebUiBuiltInKeywords as WebUI
import internal.GlobalVariable

/**
 * Keyword bantu untuk pengujian SIFAK.
 * SESUAIKAN tiga locator di bawah dengan halaman login SIFAK yang asli
 * (klik kanan elemen di browser > Inspect untuk melihat name/id-nya).
 */
class Helper {

	static final String XP_USERNAME  = "//input[@type='email']"
	static final String XP_PASSWORD  = "//input[@type='password']"
	static final String XP_BTN_LOGIN = "//button[@type='submit']"
	static final String XP_BTN_LOGOUT = "//*[contains(normalize-space(.),'Logout') or contains(normalize-space(.),'Keluar')][self::a or self::button]"

	/** Membuat TestObject dari xpath tanpa perlu Object Repository. */
	static TestObject xp(String xpath) {
		TestObject t = new TestObject(xpath)
		t.addProperty('xpath', ConditionType.EQUALS, xpath)
		return t
	}

	/** Login ke SIFAK pada tenant tertentu (baseUrl = URL tenant). */
	static void login(String baseUrl, String username, String password) {
		WebUI.openBrowser('')
		WebUI.maximizeWindow()
		WebUI.navigateToUrl(baseUrl + '/login')
		WebUI.waitForElementVisible(xp(XP_USERNAME), 15, FailureHandling.STOP_ON_FAILURE)
		WebUI.setText(xp(XP_USERNAME), username, FailureHandling.STOP_ON_FAILURE)
		WebUI.setText(xp(XP_PASSWORD), password, FailureHandling.STOP_ON_FAILURE)
		WebUI.click(xp(XP_BTN_LOGIN), FailureHandling.STOP_ON_FAILURE)
		// tunggu sampai URL berpindah dari halaman login (maksimal 15 detik)
		for (int i = 0; i < 15 && WebUI.getUrl().contains('/login'); i++) {
			WebUI.delay(1)
		}
		WebUI.waitForPageLoad(15)
	}

	/** Logout tanpa menutup browser. */
	static void logout() {
		if (WebUI.verifyElementPresent(xp(XP_BTN_LOGOUT), 5, com.kms.katalon.core.model.FailureHandling.OPTIONAL)) {
			WebUI.click(xp(XP_BTN_LOGOUT))
			WebUI.waitForPageLoad(10)
		}
	}

	/** Teks seluruh halaman yang sedang dibuka. */
	static String isiHalaman() {
		return WebUI.getText(xp('//body'))
	}

	/** True bila akses ditolak: pesan penolakan, halaman login, atau dialihkan dari halaman tujuan. */
	static boolean aksesDitolak(String pathTujuan = null) {
		String url = WebUI.getUrl()
		String body = isiHalaman()
		boolean pesanDitolak = url.contains('/login') || url.contains('/403') || url.contains('/404') ||
			(body =~ /(?i)(403|404|forbidden|unauthorized|tidak memiliki akses|akses ditolak|tidak ditemukan|not found)/).find()
		boolean dialihkan = false
		if (pathTujuan != null) {
			String pathSekarang = new URL(url).getPath()
			dialihkan = !pathSekarang.startsWith(pathTujuan)
		}
		return pesanDitolak || dialihkan
	}

	/** Mengirim request API dengan token Bearer (token boleh null untuk uji tanpa token). */
	static ResponseObject api(String method, String url, String token, String tenantSlug = null, String jsonBody = null) {
		List<TestObjectProperty> headers = []
		headers.add(new TestObjectProperty('Accept', ConditionType.EQUALS, 'application/json'))
		if (token != null) {
			headers.add(new TestObjectProperty('Authorization', ConditionType.EQUALS, 'Bearer ' + token))
		}
		if (tenantSlug != null) {
			headers.add(new TestObjectProperty('X-Tenant', ConditionType.EQUALS, tenantSlug))
		}
		if (jsonBody != null) {
			headers.add(new TestObjectProperty('Content-Type', ConditionType.EQUALS, 'application/json'))
		}
		RestRequestObjectBuilder b = new RestRequestObjectBuilder()
			.withRestUrl(url)
			.withRestRequestMethod(method)
			.withHttpHeaders(headers)
		if (jsonBody != null) {
			b.withTextBodyContent(jsonBody)
		}
		RequestObject req = b.build()
		return WS.sendRequest(req)
	}

	/** Gagal bila status code tidak termasuk daftar yang diharapkan. */
	static void cekStatus(ResponseObject res, List<Integer> diharapkan, String keterangan) {
		int kode = res.getStatusCode()
		assert diharapkan.contains(kode) : "${keterangan}: status ${kode}, seharusnya salah satu dari ${diharapkan}"
	}
}
