/*
 * Shared map helpers for delivery riders and the owner's tracking view.
 * Uses the self-hosted Leaflet build and free OpenStreetMap services:
 *   - tiles:     tile.openstreetmap.org
 *   - routing:   router.project-osrm.org (driving directions)
 *   - geocoding: nominatim.openstreetmap.org (address -> coordinates)
 * Every network helper fails soft so the app stays usable when a service is down.
 *
 * Note: common.js defines its own global `L`, so Leaflet is always read from window.L.
 */
const DMap = (() => {
  const leaflet = () => window.L;
  const TILES = 'https://tile.openstreetmap.org/{z}/{x}/{y}.png';
  const ATTRIBUTION = '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a>';
  const DEFAULT_CENTER = [14.5995, 120.9842];

  const ready = () => !!(leaflet() && leaflet().map);
  const valid = (p) => p && Number.isFinite(+p.lat) && Number.isFinite(+p.lng) && p.lat !== null && p.lng !== null;

  /** Straight-line distance in metres. */
  const distance = (a, b) => {
    const rad = Math.PI / 180;
    const dLat = (b.lat - a.lat) * rad;
    const dLng = (b.lng - a.lng) * rad;
    const h =
      Math.sin(dLat / 2) ** 2 + Math.cos(a.lat * rad) * Math.cos(b.lat * rad) * Math.sin(dLng / 2) ** 2;
    return 2 * 6371000 * Math.asin(Math.sqrt(h));
  };
  const fmtDistance = (m) => (m < 950 ? Math.max(10, Math.round(m / 10) * 10) + ' m' : (m / 1000).toFixed(1) + ' km');
  const fmtDuration = (s) => {
    const min = Math.max(1, Math.round(s / 60));
    return min < 60 ? min + ' min' : Math.floor(min / 60) + ' h ' + (min % 60) + ' min';
  };

  const create = (el) => {
    const map = leaflet().map(el, { zoomControl: true, attributionControl: true, tap: true }).setView(DEFAULT_CENTER, 12);
    leaflet().tileLayer(TILES, { maxZoom: 19, attribution: ATTRIBUTION }).addTo(map);
    return map;
  };

  const pin = (kind, label) =>
    leaflet().divIcon({
      className: 'dm-icon',
      html: `<span class="dm-pin ${kind}"><b>${label ?? ''}</b></span>`,
      iconSize: [34, 42],
      iconAnchor: [17, 40],
    });
  const me = () =>
    leaflet().divIcon({
      className: 'dm-icon',
      html: '<span class="dm-me"><i></i></span>',
      iconSize: [22, 22],
      iconAnchor: [11, 11],
    });

  const withTimeout = async (url, ms) => {
    const controller = new AbortController();
    const timer = setTimeout(() => controller.abort(), ms);
    try {
      const response = await fetch(url, { signal: controller.signal, headers: { Accept: 'application/json' } });
      if (!response.ok) throw new Error('HTTP ' + response.status);
      return await response.json();
    } finally {
      clearTimeout(timer);
    }
  };

  /** Driving route between two points. Returns { points: [[lat,lng]...], meters, seconds } or null. */
  const route = async (from, to) => {
    try {
      const url =
        `https://router.project-osrm.org/route/v1/driving/${from.lng},${from.lat};${to.lng},${to.lat}` +
        '?overview=full&geometries=geojson';
      const data = await withTimeout(url, 9000);
      const found = data.routes && data.routes[0];
      if (!found) return null;
      return {
        points: found.geometry.coordinates.map(([lng, lat]) => [lat, lng]),
        meters: found.distance,
        seconds: found.duration,
      };
    } catch (error) {
      return null;
    }
  };

  /**
   * Look an address up. Customers type "street, building, barangay, city", which OSM often
   * only knows at the coarser end, so retry with the leading parts dropped.
   */
  const geocode = async (address) => {
    const parts = String(address || '')
      .split(/[,\n]/)
      .map((part) => part.trim())
      .filter(Boolean);
    const tries = [];
    for (let skip = 0; skip < Math.min(parts.length, 3); skip++) {
      const query = parts.slice(skip).join(', ');
      if (query.length >= 4) tries.push(query);
    }
    for (let i = 0; i < tries.length; i++) {
      if (i) await new Promise((resolve) => setTimeout(resolve, 1100)); // Nominatim: max 1 request/second
      try {
        const list = await withTimeout(
          'https://nominatim.openstreetmap.org/search?format=jsonv2&limit=1&q=' + encodeURIComponent(tries[i]),
          9000
        );
        if (list && list[0]) return { lat: +list[0].lat, lng: +list[0].lon, precise: i === 0 };
      } catch (error) {
        /* try the next, coarser query */
      }
    }
    return null;
  };

  /** Deep link that opens turn-by-turn navigation in the rider's maps app. */
  const navUrl = (delivery) => {
    const target = valid(delivery) ? `${delivery.lat},${delivery.lng}` : encodeURIComponent(delivery.address || '');
    return `https://www.google.com/maps/dir/?api=1&travelmode=driving&destination=${target}`;
  };

  return { ready, valid, distance, fmtDistance, fmtDuration, create, pin, me, route, geocode, navUrl, leaflet };
})();
