// Map and image loading for the hand-painted v2 rooms.
// Every JSON in assets/game/maps/ has "version": 2.

const mapCache = new Map();
const imageCache = new Map();

// Room art, sprites and UI frames live in public/game/, outside AssetMapper, so
// their URLs carry no digest. The controller passes a version derived from the
// files' mtimes; without it a browser can keep showing an old room background
// for hours after tools/convert-art.py rewrote it (Last-Modified only = heuristic
// caching).
let assetVersion = '';

export function setAssetVersion(version) {
  assetVersion = version === undefined || version === null ? '' : String(version);
}

/** Append the game art version to a public image URL (idempotent). */
export function versionedUrl(url) {
  if (!assetVersion || !url || url.startsWith('data:') || url.includes('?v=')) {
    return url;
  }

  return `${url}${url.includes('?') ? '&' : '?'}v=${encodeURIComponent(assetVersion)}`;
}

export async function fetchMap(url) {
  if (!mapCache.has(url)) {
    const response = await fetch(url, { credentials: 'same-origin' });
    if (!response.ok) {
      throw new Error(`Map ${url} returned ${response.status}`);
    }
    mapCache.set(url, await response.json());
  }

  return mapCache.get(url);
}

export function loadImage(url) {
  const source = versionedUrl(url);
  if (imageCache.has(source)) {
    return imageCache.get(source);
  }

  const promise = new Promise((resolve, reject) => {
    const image = new Image();
    image.decoding = 'async';
    image.addEventListener('load', () => resolve(image), { once: true });
    image.addEventListener('error', () => {
      imageCache.delete(source);
      reject(new Error(`Image ${source} failed to load`));
    }, { once: true });
    image.src = source;
  });

  imageCache.set(source, promise);
  return promise;
}

/**
 * Warm the cache with the images of every reachable neighbour room.
 * Called after the current map is visible, so it never delays the first frame.
 *
 * @param {object} map current map
 * @param {Record<string, string>} maps map id -> map JSON url (from Twig)
 * @returns {Promise<void>}
 */
export async function preloadNeighbors(map, maps = {}) {
  const targets = [...new Set((map.doors ?? []).map((door) => door.to))]
    .filter((id) => id && maps[id]);

  await Promise.all(targets.map(async (id) => {
    try {
      const neighbor = await fetchMap(maps[id]);
      if (neighbor.image) {
        await loadImage(neighbor.image);
      }
    } catch (error) {
      // A missing neighbour must not break the room the player is in.
      console.warn(`Could not preload neighbour ${id}`, error);
    }
  }));
}
