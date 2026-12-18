/**
 * Globals provided by WordPress (wp_localize_script) and the vendor scripts enqueued by Boot.php
 */
declare global {
  interface Window {
    wpc: { ajaxUrl: string; restUrl: string; debug: boolean; nonce: string; vendor?: { maplibre?: string; markerclusterer?: string; scrollreveal?: string } };
    maplibregl: any;
    markerClusterer: any;
    google: any;
    tns: any;
    [key: string]: any;
  }
  const google: any;
  const tns: any;
}

export {};
