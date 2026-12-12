import static com.kms.katalon.core.testdata.TestDataFactory.findTestData
import com.kms.katalon.core.webui.keyword.WebUiBuiltInKeywords as WebUI
import com.kms.katalon.core.util.KeywordUtil
import groovy.json.JsonSlurper
import internal.GlobalVariable as GV
import sifak.Helper

// S-2.2 RBAC: Mahasiswa membuka panel yang bukan haknya
// Expected: semua halaman terlarang ditolak
List<String> halamanTerlarang = ["/admin", "/dosen", "/pimpinan"]
try {
	Helper.login(GV.URL_TENANT_A, GV.USER_MHS_A, GV.PASSWORD_UJI)
	KeywordUtil.logInfo("URL setelah login: " + WebUI.getUrl())
	WebUI.takeScreenshot()
	// Cek 1: login harus berhasil, kalau tidak tes ini tidak valid
	assert !WebUI.getUrl().contains('/login') : "Login gagal, tes tidak valid"

	// Cek 2 (kontrol positif): panel milik sendiri harus bisa dibuka
	WebUI.navigateToUrl(GV.URL_TENANT_A + "/mahasiswa")
	WebUI.waitForPageLoad(10)
	assert !Helper.aksesDitolak("/mahasiswa") : "Panel mahasiswa sendiri tidak bisa dibuka"

	// Cek 3 (uji utama): panel yang bukan hak harus ditolak
	halamanTerlarang.each { path ->
		WebUI.navigateToUrl(GV.URL_TENANT_A + path)
		WebUI.waitForPageLoad(10)
		assert Helper.aksesDitolak(path) : "Mahasiswa bisa membuka halaman ${path}"
	}
} finally {
	WebUI.closeBrowser()
}