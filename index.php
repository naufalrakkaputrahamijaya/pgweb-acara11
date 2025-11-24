<!DOCTYPE html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />

    <!-- leaflet css link  -->
    <link
      rel="stylesheet"
      href="https://unpkg.com/leaflet@1.7.1/dist/leaflet.css"
    />

    <title>Web-GIS with geoserver and leaflet</title>

    <style>
      body {
        margin: 0;
        padding: 0;
      }
      #map {
        width: 100%;
        height: 100vh;
      }
      /* embed container for external geoportal viewer */
      #embedContainer {
        position: absolute;
        top: 10px;
        right: 10px;
        width: 40%;
        height: 50%;
        background: white;
        border: 1px solid rgba(0,0,0,0.2);
        box-shadow: 0 2px 8px rgba(0,0,0,0.3);
        z-index: 1000;
        display: none;
      }
      #embedContainer iframe {
        width: 100%;
        height: calc(100% - 34px);
        border: 0;
      }
      #embedHeader {
        height: 34px;
        line-height: 34px;
        padding: 0 8px;
        background: #f5f5f5;
        border-bottom: 1px solid rgba(0,0,0,0.05);
      }
      .embedClose {
        float: right;
        cursor: pointer;
        padding: 4px 8px;
        background: #e74c3c;
        color: white;
        border-radius: 3px;
        font-size: 12px;
      }
      .embedToggleBtn {
        background: white;
        border: 1px solid rgba(0,0,0,0.2);
        padding: 4px 8px;
        border-radius: 3px;
        cursor: pointer;
      }
    </style>
  </head>
  <body>
    <div id="map"></div>
    <div id="embedContainer">
      <div id="embedHeader">Geoportal Embed <span class="embedClose" id="embedCloseBtn">Close</span></div>
      <iframe id="embedFrame" src="" loading="lazy"></iframe>
    </div>
  </body>
</html>

<!-- leaflet js link  -->
<script src="https://unpkg.com/leaflet@1.7.1/dist/leaflet.js"></script>

<!-- jquery link  -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>

<!-- We use standard Leaflet WMS calls and a small proxy.php to fetch GetLegendGraphic -->

<script>
    var map = L.map("map").setView([-7.677567,110.406899], 12);

    var osm = L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
        maxZoom: 19,
        attribution:
            '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
    });

    osm.addTo(map);

  // Use direct URL to GeoServer. Ensure GeoServer has CORS enabled.
  var geoserverLocal = 'http://localhost:8080/geoserver/wms';

  var wmsLayer1 = L.tileLayer.wms(geoserverLocal, {
    layers: 'pgweb10:ADMINISTRASIDESA_AR_25K',
    format: 'image/png',
    transparent: true,
    version: '1.1.1'
  }).addTo(map);

    //https://geoportal.slemankab.go.id/geoserver/geonode/jalan_kabupaten_sleman_2023/ows
  var wmsLayer2 = L.tileLayer.wms(geoserverLocal, {
    layers: 'pgweb10:JALAN_LN_25K',
    format: 'image/png',
    transparent: true
  }).addTo(map);

  var wmsLayer3 = L.tileLayer.wms(geoserverLocal, {
    layers: 'pgweb10:data_kecamatan_view',
    format: 'image/png',
    transparent: true
  }).addTo(map);

  // Legend control: create a small legend box and update it when overlay selection changes
  var legendControl = L.control({position: 'bottomleft'});
  legendControl.onAdd = function(map) {
    var div = L.DomUtil.create('div', 'info legend');
    div.style.background = 'white';
    div.style.padding = '6px';
    div.style.boxShadow = '0 0 6px rgba(0,0,0,0.3)';
    div.id = 'legendBox';
    div.innerHTML = '<strong>Legenda</strong><div id="legendContent">Pilih layer untuk melihat legenda</div>';
    return div;
  };
  legendControl.addTo(map);

  function showLegendFor(layerName, title) {
    var legendUrl = 'http://localhost:8080/geoserver/wms?SERVICE=WMS&REQUEST=GetLegendGraphic&VERSION=1.0.0&FORMAT=image/png&LAYER=' + encodeURIComponent(layerName);
    var content = document.getElementById('legendContent');
    if (!content) return;
    content.innerHTML = '<div><strong>' + (title||layerName) + '</strong></div><img src="' + legendUrl + '" alt="legend">';
  }

  // Show legend for the first layer by default
  showLegendFor('pgweb10:ADMINISTRASIDESA_AR_25K', 'Batas Administrasi Desa');

    var baseMaps = {
        "OpenStreetMap": osm
    };

  var overlayMaps = {
    "Batas Administrasi Desa": wmsLayer1,
    "Jalan": wmsLayer2,
    "Penduduk": wmsLayer3
  };

  // When user toggles overlays in the layer control, update legend accordingly
  map.on('overlayadd', function(e) {
    // choose the added layer's name and show its legend
    if (e.name === 'Batas Administrasi Desa') showLegendFor('pgweb10:ADMINISTRASIDESA_AR_25K', e.name);
    if (e.name === 'Jalan') showLegendFor('pgweb10:JALAN_LN_25K', e.name);
    if (e.name === 'Penduduk') showLegendFor('pgweb10:data_kecamatan_view', e.name);
  });

  map.on('overlayremove', function(e) {
    var content = document.getElementById('legendContent');
    if (!content) return;
    content.innerHTML = 'Pilih layer untuk melihat legenda';
  });

    var layerControl = L.control.layers(baseMaps, overlayMaps).addTo(map);

    // ==========================================================================================
    // FUNGSI UNTUK INTERAKSI DENGAN GEOSERVER (GetFeatureInfo) SAAT PETA DI-KLIK
    // ==========================================================================================

    // Menjalankan fungsi setiap kali event 'click' terjadi pada peta
    map.on('click', function(e) {
        
        // Mendefinisikan alamat dasar dari layanan WMS di GeoServer
        var geoserverUrl = 'http://localhost:8080/geoserver/wms';

        // Mengambil ukuran peta (lebar dan tinggi) dalam piksel saat ini
        var mapSize = map.getSize();
        // Mengambil batasan geografis (bounding box) dari area peta yang sedang terlihat
        var mapBounds = map.getBounds();

        // Mempersiapkan parameter yang dibutuhkan untuk permintaan GetFeatureInfo
        var params = {
            service: 'WMS',
            version: '1.1.1',
            request: 'GetFeatureInfo',
            layers: 'pgweb10:ADMINISTRASIDESA_AR_25K', // Nama layer WMS yang ingin ditanyai
            query_layers: 'pgweb10:ADMINISTRASIDESA_AR_25K', // Nama layer yang akan di-query
            info_format: 'application/json', // Meminta GeoServer mengembalikan hasil dalam format JSON
            bbox: mapBounds.toBBoxString(), // Bounding box peta saat ini
            height: mapSize.y, // Tinggi peta dalam piksel
            width: mapSize.x,  // Lebar peta dalam piksel
            srs: 'EPSG:4326',  // Sistem referensi koordinat yang digunakan
            x: Math.round(e.containerPoint.x), // Koordinat X dari titik klik mouse (dalam piksel)
            y: Math.round(e.containerPoint.y)  // Koordinat Y dari titik klik mouse (dalam piksel)
        };

        // Menggabungkan alamat dasar dengan parameter untuk membuat URL permintaan yang lengkap
        var url = geoserverUrl + L.Util.getParamString(params, geoserverUrl);

        // Menggunakan jQuery AJAX untuk mengirim permintaan ke GeoServer
        $.ajax({
            url: url,
            // Fungsi 'success' akan dijalankan jika permintaan berhasil dan GeoServer memberikan respons
            success: function(data) {
                // 'data' berisi respons JSON dari GeoServer
                // Memeriksa apakah respons berisi data fitur
                if (data && data.features && data.features.length > 0) {
                    // Mengambil fitur pertama dari array (karena klik mungkin mengenai beberapa fitur)
                    var feature = data.features[0];
                    // Mengambil semua atribut atau properti dari fitur tersebut
                    var properties = feature.properties;
                    
                    // Membuat konten HTML untuk ditampilkan di dalam popup
                    // Ganti 'NAMOBJ' dan 'WADMKC' dengan nama kolom atribut yang benar dari data Anda
                    var popupContent = "<b>Informasi Desa</b><br>" +
                                       "Nama: " + properties.NAMOBJ + "<br>" +
                                       "Kecamatan: " + properties.WADMKC; // Contoh atribut lain

                    // Membuat dan menampilkan popup di lokasi pengguna mengklik peta
                    L.popup()
                        .setLatLng(e.latlng) // Mengatur lokasi popup
                        .setContent(popupContent) // Mengatur konten HTML popup
                        .openOn(map); // Membuka popup di peta
                }
            },
            // Fungsi 'error' akan dijalankan jika terjadi kegagalan saat mengirim permintaan
            error: function(err) {
                console.error("Gagal melakukan GetFeatureInfo:", err);
            }
        });
    });

  // --- Embed Geoportal dataset viewer (iframe) ---
  // Use the provided embed URL so content is served from geoportal (avoids CORS issues)
  var geoportalEmbedUrl = 'https://geoportal.slemankab.go.id/datasets/geonode:jalan_ln/embed';

  function openEmbed() {
    var container = document.getElementById('embedContainer');
    var frame = document.getElementById('embedFrame');
    if (!container || !frame) return;
    frame.src = geoportalEmbedUrl;
    container.style.display = 'block';
  }

  function closeEmbed() {
    var container = document.getElementById('embedContainer');
    var frame = document.getElementById('embedFrame');
    if (!container || !frame) return;
    frame.src = '';
    container.style.display = 'none';
  }

  document.getElementById('embedCloseBtn').addEventListener('click', closeEmbed);

  // Add a small control button to toggle the embed viewer
  var EmbedControl = L.Control.extend({
    options: { position: 'topright' },
    onAdd: function(map) {
      var container = L.DomUtil.create('div');
      var btn = L.DomUtil.create('button', 'embedToggleBtn', container);
      btn.innerHTML = 'Tampilkan Geoportal';
      btn.onclick = function(e) {
        // prevent map interactions when clicking
        L.DomEvent.stopPropagation(e);
        L.DomEvent.preventDefault(e);
        var c = document.getElementById('embedContainer');
        if (c && c.style.display === 'block') closeEmbed(); else openEmbed();
      };
      return container;
    }
  });
  map.addControl(new EmbedControl());
</script>