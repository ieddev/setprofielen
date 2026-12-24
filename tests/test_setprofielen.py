"""Test van de setprofielen-API tegen een draaiende WordPress met de plugin (vers geactiveerd, met de startvulling).

    python3 tests/test_setprofielen.py http://127.0.0.1:8099/?rest_route=/setprofielen/v1

Niet voor de echte site: de test stuurt nepmeldingen (en loopt tegen de daglimiet aan).
"""
import json
import sys
import unittest
import urllib.error
import urllib.parse
import urllib.request
import uuid

API = sys.argv.pop(1) if len(sys.argv) > 1 else ""


def url(pad, **params):
    sep = "&" if "?" in API else "?"
    return API + pad + (sep + urllib.parse.urlencode(params, doseq=True) if params else "")


def haal(pad, kop=None, **params):
    req = urllib.request.Request(url(pad, **params), headers=kop or {})
    try:
        with urllib.request.urlopen(req) as r:
            tekst = r.read().decode()
            return r.status, dict(r.headers), json.loads(tekst) if tekst else None
    except urllib.error.HTTPError as f:
        tekst = f.read().decode()
        return f.code, dict(f.headers), json.loads(tekst) if tekst else None


def meld(**velden):
    body = {"installatie": uuid.uuid4().hex, "programma": "AX25Chat", "versie": "win-v0.31", "platform": "windows",
            "hamlib": "4.7.2", "usb": "10c4:ea70 Silicon Labs CP2105 Dual USB to UART Bridge Controller",
            "yaesu_id": "0462", "uitkomst": "werkt",
            "profiel": {"cat_model": 1037, "cat_baud": 38400, "cat_handshake": "", "ptt_methode": "CAT",
                        "cat_mode": "PKTUSB", "modem": "300", "txdelay_ms": 300, "geluid": "USB Audio CODEC"}}
    body.update(velden)
    req = urllib.request.Request(url("/melding"), data=json.dumps(body).encode(), method="POST",
                                 headers={"Content-Type": "application/json"})
    try:
        with urllib.request.urlopen(req) as r:
            return r.status, json.loads(r.read().decode())
    except urllib.error.HTTPError as f:
        return f.code, json.loads(f.read().decode())


def probleem(**velden):
    body = {"installatie": uuid.uuid4().hex, "programma": "AX25Chat", "versie": "win-v0.76", "platform": "windows",
            "roepnaam": "PD3PAM", "contact": "", "omschrijving": "Na wisselen naar 20 m zendt hij niet",
            "bijlage": "AX25Chat probleemmelding\nregel 1\n"}
    body.update(velden)
    req = urllib.request.Request(url("/probleem"), data=json.dumps(body).encode(), method="POST",
                                 headers={"Content-Type": "application/json"})
    try:
        with urllib.request.urlopen(req) as r:
            return r.status, json.loads(r.read().decode())
    except urllib.error.HTTPError as f:
        return f.code, json.loads(f.read().decode())


@unittest.skipUnless(API, "geef het adres van de API mee")
class TestSetprofielen(unittest.TestCase):
    def test_1_alle_en_etag(self):
        st, kop, data = haal("/alle")
        self.assertEqual(st, 200)
        self.assertEqual(data["formaat"], 1)
        modellen = {s["model"]: s for s in data["sets"]}
        self.assertIn("IC-9700", modellen)
        self.assertEqual(len(modellen["IC-9700"]["profielen"]), 2)
        self.assertEqual(modellen["FT-991 / FT-991A"]["yaesu_id"], ["0570", "0670"])
        self.assertEqual(modellen["FTX-1"]["profielen"], [], "een nieuw profiel hoort niet in /alle")
        self.assertIn("EX075 | FM OUT LEVEL | 55-70", modellen["FT-991 / FT-991A"]["controles"])
        self.assertIn("1A050120 | USB SEND | 0,4", modellen["IC-9700"]["controles"])
        self.assertIn("1A050067 | DATA MOD", modellen["IC-7300"]["controles"])
        self.assertEqual(modellen["UV-5R"]["controles"], "", "zonder CAT geen controles")
        etag = kop.get("ETag") or kop.get("Etag")
        st, _, data = haal("/alle", {"If-None-Match": etag})
        self.assertEqual(st, 304)

    def test_2_profielen_icom(self):
        usb = "10c4:ea60 Silicon Labs CP2102N USB to UART Bridge Controller IC-9700 12001234 A"
        st, _, data = haal("/profielen", usb=usb, platform="pi")
        self.assertEqual(st, 200)
        self.assertEqual([p["set"]["model"] for p in data["profielen"]], ["IC-9700"])
        st, _, data = haal("/profielen", usb=usb, platform="windows")
        self.assertEqual([p["ptt_methode"] for p in data["profielen"]], ["RTS", "CAT"], "eigen platform eerst")
        # Een IC-7300 krijgt niet de IC-9700
        st, _, data = haal("/profielen", usb="10c4:ea60 IC-7300 03001234")
        self.assertEqual({p["set"]["model"] for p in data["profielen"]}, {"IC-7300"})

    def test_3_profielen_yaesu(self):
        cp = "10c4:ea70 Silicon Labs CP2105 Dual USB to UART Bridge Controller"
        st, _, data = haal("/profielen", usb=cp, platform="windows")
        self.assertEqual([p["set"]["model"] for p in data["profielen"]], ["FT-991 / FT-991A"])
        self.assertIn("FTDX3000", [s["model"] for s in data["sets_zonder_profiel"]])
        st, _, data = haal("/profielen", usb=cp, platform="windows", ook_nieuw=1, hamlib="4.7.2")
        self.assertIn("FTX-1", [p["set"]["model"] for p in data["profielen"]])
        st, _, data = haal("/profielen", usb=cp, platform="linux", ook_nieuw=1, hamlib="4.5.5")
        self.assertNotIn("FTX-1", [p["set"]["model"] for p in data["profielen"]], "Hamlib 4.5 kent de FTX-1 niet")
        st, _, data = haal("/profielen", usb=cp, yaesu_id="0462")
        self.assertEqual(data["profielen"], [])
        self.assertEqual([s["model"] for s in data["sets_zonder_profiel"]], ["FTDX3000"])
        st, _, data = haal("/profielen")
        self.assertEqual(st, 400)

    def test_4_sets(self):
        st, _, data = haal("/sets")
        self.assertGreaterEqual(len(data["sets"]), 20)

    def test_5_melding_wordt_bevestigd(self):
        inst = uuid.uuid4().hex
        st, a = meld(installatie=inst)
        self.assertEqual((st, a["status"]), (200, "nieuw"))
        st, b = meld(installatie=inst)                         # zelfde station: telt niet dubbel
        self.assertEqual((b["profiel_id"], b["status"]), (a["profiel_id"], "nieuw"))
        st, c = meld()                                         # tweede station
        self.assertEqual((c["profiel_id"], c["status"]), (a["profiel_id"], "bevestigd"))
        st, _, data = haal("/profielen", usb="10c4:ea70 CP2105", yaesu_id="0462", platform="windows")
        p = data["profielen"][0]
        self.assertEqual((p["set"]["model"], p["cat_baud"], p["werkt"]), ("FTDX3000", 38400, 2))
        st, d = meld(installatie=inst, uitkomst="mislukt")     # stem veranderd
        st, _, data = haal("/profielen", yaesu_id="0462", platform="windows")
        self.assertEqual((data["profielen"][0]["werkt"], data["profielen"][0]["mislukt"]), (1, 1))

    def test_5b_melding_telt_bij_profiel_voor_alle_platforms(self):
        st, _, data = haal("/alle")
        voor = next(p for s in data["sets"] if s["model"] == "IC-9700" for p in s["profielen"] if p["platform"] == "alle")
        st, a = meld(yaesu_id="", usb="10c4:ea60 Silicon Labs CP2102N IC-9700_A-if00",
                     profiel={"cat_model": 3081, "cat_baud": 115200, "ptt_methode": "CAT", "cat_mode": "PKTFM",
                              "modem": "1200", "txdelay_ms": 300, "geluid": "CODEC"})
        self.assertEqual((st, a["profiel_id"]), (200, voor["id"]), "geen dubbel windows-profiel")
        st, _, data = haal("/alle")
        na = next(p for s in data["sets"] for p in s["profielen"] if p["id"] == voor["id"])
        self.assertEqual(na["werkt"], voor["werkt"] + 1)
        # FTX-1 (startvulling: hamlib_min 4.7, status nieuw): een melding telt daar ook mee
        st, b = meld(yaesu_id="0840", platform="linux",
                     profiel={"cat_model": 1051, "cat_baud": 38400, "ptt_methode": "CAT", "cat_mode": "PKTFM",
                              "modem": "1200"})
        st, _, data = haal("/profielen", yaesu_id="0840", platform="linux", ook_nieuw=1, hamlib="4.7.2")
        self.assertEqual([p["id"] for p in data["profielen"]], [b["profiel_id"]])
        self.assertEqual(data["profielen"][0]["hamlib_min"], "4.7")

    def test_5c_set_zonder_cat(self):
        st, _, data = haal("/alle")
        uv = next(s for s in data["sets"] if s["model"] == "UV-5R")
        self.assertEqual((uv["merk"], uv["hamlib_model"], uv["usb"]), ("Baofeng", 0, []))
        p = uv["profielen"][0]
        self.assertEqual((p["cat_model"], p["aansluiting"], p["ptt_methode"]), (0, "digirig", "RTS"))
        digirig = "10c4:ea60 Silicon Labs CP2102 USB to UART Bridge Controller"
        # Gekozen uit /sets: telt mee bij het bestaande profiel
        st, a = meld(yaesu_id="", usb=digirig, set_id=uv["id"],
                     profiel={"cat_model": 0, "aansluiting": "digirig", "ptt_methode": "RTS", "modem": "1200",
                              "txdelay_ms": 400})
        self.assertEqual((st, a["profiel_id"]), (200, p["id"]))
        # Zelf ingetypt, onbekende set: nieuwe set zonder merk, nieuw profiel
        st, b = meld(yaesu_id="", usb=digirig, set_naam="Quansheng UV-K5",
                     profiel={"cat_model": 0, "aansluiting": "digirig", "ptt_methode": "RTS", "modem": "1200"})
        self.assertEqual((st, b["status"]), (200, "nieuw"))
        st, _, sets = haal("/sets")
        self.assertNotIn("Quansheng UV-K5", [s["model"] for s in sets["sets"]], "nog geen merk: niet in /sets")
        # Op naam gevonden ('Baofeng UV-5R')
        st, c = meld(yaesu_id="", usb=digirig, set_naam="baofeng uv-5r",
                     profiel={"cat_model": 0, "aansluiting": "digirig", "ptt_methode": "RTS", "modem": "1200"})
        self.assertEqual(c["profiel_id"], p["id"])
        # De USB-chip van de DigiRig wordt nooit aan de UV-5R gekoppeld
        st, _, data = haal("/alle")
        self.assertEqual(next(s for s in data["sets"] if s["model"] == "UV-5R")["usb"], [])
        # Zonder set of met CAT-PTT: fout
        st, d = meld(yaesu_id="", profiel={"cat_model": 0, "aansluiting": "digirig", "ptt_methode": "RTS"})
        self.assertEqual(st, 400)
        st, d = meld(yaesu_id="", set_id=uv["id"], profiel={"cat_model": 0, "aansluiting": "digirig", "ptt_methode": "CAT"})
        self.assertEqual(st, 400)

    def test_5d_geluidskaart_niet_van_de_set(self):
        """IC-705 met 'DisplayLink Audio' (dock): blijft nieuw, ook na twee stations; de beheerder beslist."""
        prof = {"cat_model": 3085, "cat_baud": 19200, "ptt_methode": "VOX", "cat_mode": "PKTLSB", "modem": "300",
                "geluid": "2- DisplayLink Audio"}
        st, a = meld(yaesu_id="", usb="0c26:0036 usb-Icom_Inc._IC-705_1-if00-port0", profiel=prof)
        self.assertEqual((st, a["status"]), (200, "nieuw"))
        st, b = meld(yaesu_id="", usb="0c26:0036 usb-Icom_Inc._IC-705_1-if00-port0", profiel=prof)
        self.assertEqual((b["profiel_id"], b["status"]), (a["profiel_id"], "nieuw"))

    def test_5e_toepassingen(self):
        """GET /toepassingen (RigReady): menu's per toepassing in de vorm van common/data in ieddev/rigready."""
        st, kop, data = haal("/toepassingen")
        self.assertEqual((st, data["format"]), (200, 1))
        sets = {f"{t['brand']} {t['model']}": t for t in data["transceivers"]}
        self.assertEqual(sets["Icom IC-9700"]["civ_address"], "A2")
        ft991 = sets["Yaesu FT-991 / FT-991A"]["applications"]
        self.assertEqual(sorted(ft991), ["ft8", "packet", "sstv"])
        menu = next(c for c in ft991["ft8"]["checks"] if c["command"] == "EX070")
        self.assertEqual((menu["values"], menu["good"]), ({"0": "MIC", "1": "REAR"}, [1]))
        self.assertEqual(sorted(menu["why"]), ["de", "en", "nl"])
        self.assertEqual([p["application"] for p in sets["Yaesu FT-991 / FT-991A"]["worked"]], ["packet"])
        for naam in ("Yaesu FTX-1", "Yaesu FTDX3000", "Yaesu FT-897D"):
            checks = sets[naam]["applications"]["ft8"]["checks"]
            self.assertTrue(checks and not any(c["verified"] for c in checks), naam)
        self.assertEqual(sets["Yaesu FT-897D"]["applications"]["ft8"]["checks"][0]["wanted"], "USER-U")
        ft818 = sets["Yaesu FT-818"]["applications"]
        self.assertEqual({t: [c["name"][:2] for c in ft818[t]["checks"]] for t in ft818},
                         {"ft8": ["26", "25", "24", "27"], "packet": ["40", "39"], "sstv": ["40", "39"]})
        self.assertTrue(all(c["verified"] and "command" not in c for m in ft818.values() for c in m["checks"]))
        self.assertEqual(sets["Yaesu FTM-200D"]["applications"]["sstv"]["checks"][0]["wanted"], "A-BAND FIX")
        st, _, _ = haal("/toepassingen", {"If-None-Match": kop.get("ETag") or kop.get("Etag")})
        self.assertEqual(st, 304)

    def test_5f_ft8_blijft_uit_de_packetlijst(self):
        """Een FT8-melding telt nooit voor packet: AX25Chat (/alle, /profielen) mag er niets van merken."""
        prof = {"cat_model": 3073, "cat_baud": 115200, "ptt_methode": "CAT", "cat_mode": "PKTUSB", "geluid": "USB Audio CODEC"}
        icom = {"programma": "RigReady", "versie": "0.9", "yaesu_id": "", "usb": "10c4:ea60 IC-7300", "profiel": prof}
        _, _, voor = haal("/alle")
        st, a = meld(toepassing="FT8", doel="WSJT-X", firmware="1.42", menus={"1A050067": 3, "DROP": 1}, **icom)
        self.assertEqual((st, a["status"]), (200, "nieuw"))
        st, b = meld(toepassing="ft8", doel="JTDX", **icom)
        self.assertEqual((b["profiel_id"], b["status"]), (a["profiel_id"], "bevestigd"))
        # Eén station met twee programma's (KOGGE gebruikt ft8): hetzelfde profiel, en het telt als één melding (zie onderaan).
        for programma in ("JS8Call", "KOGGE Chat"):
            st, c = meld(toepassing="ft8", doel=programma, installatie="station-met-twee-programmas", **icom)
            self.assertEqual((st, c["profiel_id"]), (200, a["profiel_id"]))
        _, _, na = haal("/alle")
        self.assertEqual(na["sets"], voor["sets"])
        self.assertGreater(na["versie"], voor["versie"])
        _, _, p = haal("/profielen", model=3073)
        self.assertNotIn(a["profiel_id"], [x["id"] for x in p["profielen"]])
        _, _, p = haal("/profielen", model=3073, toepassing="ft8")
        self.assertEqual([x["id"] for x in p["profielen"]], [a["profiel_id"]])
        _, _, t = haal("/toepassingen")
        ic7300 = next(x for x in t["transceivers"] if x["hamlib_model"] == 3073)
        self.assertIn(("ft8", 115200, 3), [(w["application"], w["baud"], w["works"]) for w in ic7300["worked"]])

    def test_6_onbekende_set(self):
        st, a = meld(yaesu_id="", usb="0403:6001 FTDI FT232R USB UART",
                     profiel={"cat_model": 2048, "cat_baud": 9600, "ptt_methode": "CAT"})
        self.assertEqual((st, a["status"]), (200, "nieuw"))
        st, _, data = haal("/sets")
        self.assertNotIn(2048, [s["hamlib_model"] for s in data["sets"]], "automatisch gemaakte set nog niet in /sets")

    def test_6b_ander_programma(self):
        st, a = meld(programma="WeSC")
        self.assertEqual(st, 200)

    def test_7_foute_meldingen(self):
        for velden, woord in [({"installatie": "x"}, "installatie"), ({"programma": "Spam"}, "programma"),
                              ({"uitkomst": "ja"}, "uitkomst"),
                              ({"toepassing": "morse"}, "toepassing"), ({"programma": "RigReady"}, "AX25Chat"), ({"platform": "mac"}, "platform"),
                              ({"profiel": {"cat_model": 1037, "cat_baud": 1234}}, "cat_baud"),
                              ({"profiel": {"cat_model": 0, "cat_baud": 4800}}, "cat_model"),
                              ({"profiel": {"cat_model": 1037, "cat_baud": 4800, "ptt_methode": "X"}}, "ptt")]:
            st, a = meld(**velden)
            self.assertEqual(st, 400, velden)
            self.assertIn(woord, a["fout"])

    def test_7b_probleem(self):
        """POST /probleem: foute meldingen worden geweigerd voordat er iets gemaild wordt."""
        for fout in ({"programma": "Onbekend"}, {"omschrijving": "kort"}, {"contact": "geen-adres"},
                     {"installatie": "!"}, {"bijlage": "x" * 300001}):
            st, data = probleem(**fout)
            self.assertIn(st, (400, 413), fout)
            self.assertFalse(data["ok"])
        st, data = probleem(contact="iemand@example.com")
        # 200 als de testserver kan mailen, 502 als niet (geen mailserver), 429 na de daglimiet
        self.assertIn(st, (200, 429, 502), data)

    def test_8_daglimiet(self):
        st = 200
        for _ in range(30):
            st, a = meld()
            if st != 200:
                break
        self.assertEqual(st, 429)


if __name__ == "__main__":
    unittest.main(verbosity=2)
