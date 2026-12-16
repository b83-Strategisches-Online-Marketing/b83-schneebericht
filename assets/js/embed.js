/*!
 * b83 Schneebericht – Einbettung auf fremden Seiten.
 *
 * <div class="b83-sb-embed" data-origin="https://example.at/" data-section="loipen_postalm"
 *      data-items="auloipe_1,auloipe_2" data-title="0" data-mode="inline"></div>
 * <script async src="https://example.at/wp-content/plugins/b83-schneebericht/assets/js/embed.js"></script>
 *
 * data-mode="inline": Der Bericht wird direkt in die Seite gesetzt und übernimmt Schrift
 * und Farben der Seite. Ohne Angabe (oder wenn das Laden scheitert) kommt ein iFrame.
 * data-lang: Sprache des Berichts. Ohne Angabe gilt das lang-Attribut der Seite.
 *
 * Alte Container mit der Klasse "tvb-sb-embed" werden ebenfalls erkannt.
 */
(function () {
	"use strict";

	var frames = [];

	function buildUrl(origin, params) {
		var base = origin.replace(/\/+$/, "") + "/";
		var q = [];
		for (var k in params) {
			if (!Object.prototype.hasOwnProperty.call(params, k)) continue;
			if (params[k] === null || params[k] === undefined || params[k] === "") continue;
			q.push(encodeURIComponent(k) + "=" + encodeURIComponent(String(params[k])));
		}
		return base + "?" + q.join("&");
	}

	function pageLang(container) {
		var lang = container.getAttribute("data-lang") || document.documentElement.getAttribute("lang") || "";
		return /^[a-z]{2,3}([_-][a-z0-9]{2,8})?$/i.test(lang) ? lang : "";
	}

	function addStylesheet(href) {
		if (typeof href !== "string" || !/^https?:\/\//i.test(href)) return;
		var links = document.querySelectorAll("link[data-b83-sb-css]");
		for (var i = 0; i < links.length; i++) {
			if (links[i].getAttribute("href") === href) return;
		}
		var link = document.createElement("link");
		link.rel = "stylesheet";
		link.href = href;
		link.setAttribute("data-b83-sb-css", "1");
		document.head.appendChild(link);
	}

	function showIframe(container, origin, params) {
		var iframe = document.createElement("iframe");
		iframe.src = buildUrl(origin, params);
		iframe.loading = "lazy";
		iframe.title = container.getAttribute("data-label") || "Schneebericht";
		iframe.setAttribute("scrolling", "no");
		iframe.style.cssText = "width:100%;border:0;display:block;overflow:hidden;height:200px;";

		frames.push({ iframe: iframe });

		container.innerHTML = "";
		container.appendChild(iframe);
	}

	function showInline(container, origin, params) {
		var jsonParams = {};
		for (var k in params) {
			if (Object.prototype.hasOwnProperty.call(params, k)) jsonParams[k] = params[k];
		}
		jsonParams.format = "json";

		fetch(buildUrl(origin, jsonParams), { credentials: "omit" })
			.then(function (r) {
				return r.json();
			})
			.then(function (d) {
				if (!d || typeof d.html !== "string") throw new Error("Schneebericht: ungültige Antwort");
				addStylesheet(d.css);
				container.innerHTML = '<div class="b83-sb-inline">' + d.html + "</div>";
			})
			.catch(function () {
				// z. B. Website nicht freigegeben oder ältere Plugin-Version: wie bisher per iFrame.
				showIframe(container, origin, params);
			});
	}

	function initOne(container) {
		if (container.getAttribute("data-b83-ready")) return;
		container.setAttribute("data-b83-ready", "1");

		var origin = container.getAttribute("data-origin") || "";
		var section = container.getAttribute("data-section") || "";

		if (!/^https?:\/\//i.test(origin) || !section) {
			container.textContent = "Schneebericht: data-origin oder data-section fehlt.";
			return;
		}

		var params = {
			b83_schneebericht_embed: section,
			items: container.getAttribute("data-items") || "",
			title: container.getAttribute("data-title") === "0" ? "0" : "",
			template: container.getAttribute("data-template") || "",
			b83_lang: pageLang(container)
		};

		if (container.getAttribute("data-mode") === "inline" && typeof window.fetch === "function") {
			showInline(container, origin, params);
		} else {
			showIframe(container, origin, params);
		}
	}

	// Ein gemeinsamer Listener: jede Höhenmeldung wird nur dem iFrame zugeordnet, das sie gesendet hat.
	window.addEventListener("message", function (e) {
		var d = e.data;
		if (!d || d.type !== "b83-sb-embed-height") return;
		for (var i = 0; i < frames.length; i++) {
			var f = frames[i];
			// Nur das eigene iFrame darf seine Höhe setzen (Quelle statt Herkunft prüfen,
			// damit Weiterleitungen z. B. auf www. nicht stören).
			if (f.iframe.contentWindow !== e.source) continue;
			var h = parseInt(d.height, 10);
			if (isFinite(h) && h >= 20 && h < 20000) f.iframe.style.height = h + "px";
			return;
		}
	});

	function initAll() {
		var nodes = document.querySelectorAll(".b83-sb-embed, .tvb-sb-embed");
		for (var i = 0; i < nodes.length; i++) initOne(nodes[i]);
	}

	if (document.readyState === "loading") {
		document.addEventListener("DOMContentLoaded", initAll);
	} else {
		initAll();
	}
})();
