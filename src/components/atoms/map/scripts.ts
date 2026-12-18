import Component from "@scripts/types/component";

/**
 * The map styles of OpenFreeMap (free and without an API key) that can be used by name for MapLibre maps
 */
const MAPLIBRE_STYLES = ['liberty', 'bright', 'positron', 'dark', 'fiord'];
const MAPLIBRE_STYLE_URL = 'https://tiles.openfreemap.org/styles/';

// The maximum zoom level when fitting the map to the markers (Google Maps zoom levels)
const MAX_FIT_ZOOM = 15;

let maplibreLoader: Promise<any> | null = null;
let clustererLoader: Promise<any> | null = null;

/**
 * Loads the Google Maps MarkerClusterer, an ES module, only when a Google map uses clustering.
 * If it is already available globally (window.markerClusterer, as loaded by the official script), that version is used.
 */
function loadMarkerClusterer(): Promise<any> {
    if( typeof window.markerClusterer !== 'undefined' ) {
        return Promise.resolve(window.markerClusterer);
    }

    const source = window.wpc?.vendor?.markerclusterer;

    if( ! source ) {
        return Promise.resolve(null);
    }

    if( ! clustererLoader ) {
        clustererLoader = import(source).catch( (error: Error) => {
            if( window.wpc?.debug ) {
                console.warn('The marker clusterer could not be loaded', error);
            }
            return null;
        });
    }

    return clustererLoader;
}

/**
 * Loads MapLibre GL JS, which is an ES module, only when a MapLibre map is displayed.
 * If MapLibre is already available globally (for example when loaded by a theme), that version is used.
 */
function loadMapLibre(): Promise<any> {
    if( typeof window.maplibregl !== 'undefined' ) {
        return Promise.resolve(window.maplibregl);
    }

    const source = window.wpc?.vendor?.maplibre;

    if( ! source ) {
        return Promise.resolve(null);
    }

    if( ! maplibreLoader ) {
        maplibreLoader = import(source).then( (module: any) => {
            window.maplibregl = module;
            return module;
        }).catch( (error: Error) => {
            if( window.wpc?.debug ) {
                console.warn('MapLibre could not be loaded', error);
            }
            return null;
        });
    }

    return maplibreLoader;
}

/**
 * Creates a map with Google Maps or MapLibre (OpenStreetMap)
 */
const CustomMap: Component = {
    elements: document.getElementsByClassName('atom-map') as HTMLCollectionOf<HTMLElement>,
    init(): void {

        if( ! this.elements || this.elements.length < 1) {
            return;
        }

        for(const mapElement of this.elements) {
            this.setupMap(mapElement);
        }
    },

    /**
     * Setup a map
     * @param map The element for the map container
     */
    setupMap(mapElement: HTMLElement): void {

        const canvas = mapElement.querySelector('.components-maps-canvas') as HTMLElement;

        if( ! canvas ) {
            return;
        }

        const id = canvas.dataset.id;
        const attributes = id ? window[id] : undefined;

        if( ! id || typeof attributes === 'undefined' ) {
            return;
        }

        if( attributes.type === 'maplibre' ) {
            this.setupMapLibre(canvas, id, attributes);
            return;
        }

        if(typeof window.google === 'undefined') {
            return;
        }

        const center = new google.maps.LatLng(parseFloat(attributes.center.lat), parseFloat(attributes.center.lng))
        const mapInstance = new google.maps.Map(canvas, {
            center,
            scrollwheel: false,
            styles: typeof attributes.styles !== 'undefined' ? attributes.styles : '',
            zoom: parseInt(attributes.zoom)
        });

        // The map instance is accessible through the global scope
        window[id].map = mapInstance;

        if( attributes.markers ) {
            this.setupMapMarkers(mapInstance, attributes.markers, attributes.fit, center, attributes.cluster, id);
        }

    },

    /**
     * Setup markers in a Google map
     *
     * @param map The map instance
     * @param markers The unformatted marker input
     * @param fit Whether the markers should fit inside the map canvas
     * @param center The map center
     * @param cluster Whether markers are clustered, or the cluster options
     * @param id The id of the map
     */
    setupMapMarkers(map: any, markers: any, fit: any, center: any, cluster: any = false, id: string = ''): void {
        const bounds = new google.maps.LatLngBounds();
        const markerInstances: any = [];
        const clustered = !!cluster && Array.isArray(markers) && markers.length > 1;
        let geocoder: any = null;
        let positioned = false;

        // Clustered markers are added to the map by the clusterer, once it is loaded and the marker has a position
        const clusterer = clustered ? this.createGoogleClusterer(map, typeof cluster === 'object' ? cluster : {}, id) : null;

        bounds.extend(center);

        // Fits the map to the markers. This is executed again when geocoded markers are positioned.
        const fitBounds = () => {
            if( ! fit ) {
                return;
            }

            map.fitBounds(bounds);

            // Define the maximum zoom, even after bounds have changed
            google.maps.event.addListenerOnce(map, 'bounds_changed', () => {
                if(map.getZoom() > MAX_FIT_ZOOM) {
                    map.setZoom(MAX_FIT_ZOOM);
                }
            });
        };

        const positionMarker = (marker: any, position: any) => {
            marker.setPosition(position);
            bounds.extend(position);
            positioned = true;

            if( clusterer ) {
                clusterer.then( (instance: any) => instance ? instance.addMarker(marker) : marker.setMap(map) );
            }
        };

        markers.forEach( (marker: any, index: number) => {

            markerInstances[index] = new google.maps.Marker({
                draggable: false,
                icon: typeof marker.icon !== 'undefined' ? marker.icon : '',
                map: clustered ? null : map,
                title: typeof marker.title === 'string' ? marker.title : undefined
            });

            if(marker.lat && marker.lng) {
                positionMarker(markerInstances[index], new google.maps.LatLng(parseFloat(marker.lat), parseFloat(marker.lng)));
            } else if(typeof marker.address !== 'undefined' && marker.address) {
                // Geocoding is asynchronous, so the marker is positioned (and the map fitted again) when the result arrives
                geocoder = geocoder !== null ? geocoder : new google.maps.Geocoder();
                geocoder.geocode({'address': marker.address}, (results: any, status: string) => {
                    if(status === 'OK') {
                        positionMarker(markerInstances[index], results[0].geometry.location);
                        fitBounds();
                    } else if(window.wpc?.debug) {
                        console.warn('Geocoding of a map marker was not successfull: ' + status);
                    }
                });
            }

        });

        // Markers with an address are fitted when they are geocoded
        if( positioned ) {
            fitBounds();
        }
    },

    /**
     * Creates a MarkerClusterer for a Google map, with clusters that look like those of MapLibre maps.
     * Resolves to null if the clusterer can't be loaded, in which case markers are added to the map directly.
     *
     * @param map The map instance
     * @param options The cluster options, such as radius and max_zoom
     * @param id The id of the map
     */
    createGoogleClusterer(map: any, options: any, id: string): Promise<any> {
        return loadMarkerClusterer().then( (library: any) => {
            if( ! library?.MarkerClusterer ) {
                return null;
            }

            const algorithm = library.SuperClusterAlgorithm ? new library.SuperClusterAlgorithm({
                maxZoom: (parseInt(options.max_zoom) || 14) + 1, // Google Maps zoom levels are one higher than those of MapLibre
                radius: parseInt(options.radius) || 50
            }) : undefined;

            const clusterer = new library.MarkerClusterer({
                algorithm,
                map,
                renderer: {
                    render: ({ count, position }: { count: number, position: any }) => {
                        const size = count < 10 ? 36 : count < 100 ? 44 : 52;
                        const svg = `<svg xmlns="http://www.w3.org/2000/svg" width="${size}" height="${size}" viewBox="0 0 ${size} ${size}">` +
                            `<circle cx="${size / 2}" cy="${size / 2}" r="${size / 2 - 2}" fill="#3a7bd5" stroke="rgba(255,255,255,0.8)" stroke-width="3"/></svg>`;

                        return new google.maps.Marker({
                            icon: {
                                anchor: new google.maps.Point(size / 2, size / 2),
                                scaledSize: new google.maps.Size(size, size),
                                url: 'data:image/svg+xml;charset=UTF-8,' + encodeURIComponent(svg)
                            },
                            label: { text: String(count), color: '#fff', fontSize: '14px', fontWeight: 'bold' },
                            position,
                            title: String(count),
                            zIndex: Number(google.maps.Marker.MAX_ZINDEX) + count
                        });
                    }
                }
            });

            if( id && window[id] ) {
                window[id].clusterer = clusterer;
            }

            return clusterer;
        }).catch( (error: Error) => {
            // Without a clusterer, markers are added to the map directly
            if( window.wpc?.debug ) {
                console.warn('The markers could not be clustered', error);
            }
            return null;
        });
    },

    /**
     * Setup a MapLibre map, using the same attributes as Google Maps
     *
     * @param canvas The element for the map
     * @param id The id of the global variable with the attributes
     * @param attributes The map attributes
     */
    async setupMapLibre(canvas: HTMLElement, id: string, attributes: any): Promise<void> {
        const maplibregl = await loadMapLibre();

        if( ! maplibregl ) {
            return;
        }

        const center: [number, number] = [parseFloat(attributes.center?.lng) || 0, parseFloat(attributes.center?.lat) || 0];

        // MapLibre uses 512 pixel tiles, so its zoom levels are one lower than those of Google Maps for the same scale
        const map = new maplibregl.Map({
            container: canvas,
            center,
            scrollZoom: false,
            style: this.getMapLibreStyle(attributes.styles),
            zoom: Math.max(0, (parseInt(attributes.zoom) || 12) - 1)
        });

        map.addControl(new maplibregl.NavigationControl({showCompass: false}));

        // The map instance is accessible through the global scope
        window[id].map = map;

        const markers: { index: number, lngLat: [number, number], marker: any }[] = [];

        (Array.isArray(attributes.markers) ? attributes.markers : []).forEach( (marker: any, index: number) => {
            const lat = parseFloat(marker?.lat);
            const lng = parseFloat(marker?.lng);

            // Addresses are geocoded on the server. Without coordinates, the marker can't be placed.
            if( isNaN(lat) || isNaN(lng) ) {
                if( window.wpc?.debug && marker?.address ) {
                    console.warn('The map marker for ' + marker.address + ' could not be geocoded');
                }
                return;
            }

            markers.push({ index, lngLat: [lng, lat], marker: this.createMapLibreMarker(maplibregl, marker).setLngLat([lng, lat]) });
        });

        window[id].markers = markers.map( item => item.marker );

        if( attributes.cluster && markers.length > 1 ) {
            this.clusterMapLibreMarkers(maplibregl, map, id, markers, typeof attributes.cluster === 'object' ? attributes.cluster : {});
        } else {
            markers.forEach( item => item.marker.addTo(map) );
        }

        if( attributes.fit && markers.length > 0 ) {
            const bounds = new maplibregl.LngLatBounds(center, center);
            markers.forEach( item => bounds.extend(item.lngLat) );
            map.fitBounds(bounds, { padding: 40, maxZoom: MAX_FIT_ZOOM - 1, duration: 0 });
        }
    },

    /**
     * Returns the MapLibre style: a named OpenFreeMap style, a style url or a style object.
     * Google Maps styles (an array) can't be used, so the default style is used instead.
     *
     * @param styles The styles attribute
     */
    getMapLibreStyle(styles: any): any {
        if( styles && typeof styles === 'object' && ! Array.isArray(styles) ) {
            return styles;
        }

        if( typeof styles === 'string' && MAPLIBRE_STYLES.includes(styles) ) {
            return MAPLIBRE_STYLE_URL + styles;
        }

        if( typeof styles === 'string' && /^https?:\/\//i.test(styles) ) {
            return styles;
        }

        return MAPLIBRE_STYLE_URL + 'liberty';
    },

    /**
     * Creates a MapLibre marker, with the default marker or a custom icon
     *
     * @param maplibregl The MapLibre library
     * @param marker The marker attributes
     */
    createMapLibreMarker(maplibregl: any, marker: any): any {
        const icon = typeof marker?.icon === 'string' ? marker.icon : '';
        let instance;

        // Custom icons are anchored at the bottom center, like in Google Maps
        if( icon && /^(https?:\/\/|\/)/i.test(icon) ) {
            const image = document.createElement('img');
            image.src = icon;
            image.alt = '';
            image.className = 'components-maps-marker';
            instance = new maplibregl.Marker({ element: image, anchor: 'bottom' });
        } else {
            instance = new maplibregl.Marker();
        }

        if( typeof marker?.title === 'string' && marker.title ) {
            instance.getElement().title = marker.title;
            instance.getElement().setAttribute('aria-label', marker.title);
        }

        return instance;
    },

    /**
     * Clusters markers, using the clustering of a MapLibre GeoJSON source.
     * The clusters and markers are displayed as html markers, so default and custom marker icons keep working.
     *
     * @param maplibregl The MapLibre library
     * @param map The map instance
     * @param id The id of the map
     * @param markers The markers
     * @param options The cluster options, such as radius and max_zoom
     */
    clusterMapLibreMarkers(maplibregl: any, map: any, id: string, markers: any[], options: any): void {
        const source = 'wpc-markers-' + id;
        const clusters: { [key: string]: any } = {};
        let visible: { [key: string]: any } = {};

        map.on('load', () => {
            map.addSource(source, {
                type: 'geojson',
                data: {
                    type: 'FeatureCollection',
                    features: markers.map( (item, key) => ({
                        type: 'Feature',
                        properties: { key },
                        geometry: { type: 'Point', coordinates: item.lngLat }
                    }))
                },
                cluster: true,
                clusterMaxZoom: parseInt(options.max_zoom) || 14,
                clusterRadius: parseInt(options.radius) || 50
            });

            // An invisible layer, so the clustered features of the source are loaded and can be queried
            map.addLayer({ id: source, type: 'circle', source, paint: { 'circle-radius': 0, 'circle-opacity': 0 } });

            const update = () => {
                const current: { [key: string]: any } = {};

                for( const feature of map.querySourceFeatures(source) ) {
                    const properties = feature.properties || {};
                    let key: string;
                    let marker: any;

                    if( properties.cluster ) {
                        key = 'cluster-' + properties.cluster_id;
                        marker = clusters[key] = clusters[key] || this.createMapLibreCluster(maplibregl, map, source, feature);
                    } else {
                        key = 'marker-' + properties.key;
                        marker = markers[properties.key]?.marker;
                    }

                    if( ! marker || current[key] ) {
                        continue;
                    }

                    current[key] = marker;

                    if( ! visible[key] ) {
                        marker.addTo(map);
                    }
                }

                for( const key in visible ) {
                    if( ! current[key] ) {
                        visible[key].remove();
                    }
                }

                visible = current;
            };

            map.on('render', () => {
                if( map.getSource(source) && map.isSourceLoaded(source) ) {
                    update();
                }
            });
        });
    },

    /**
     * Creates the html marker for a cluster, which zooms into the cluster when clicked
     *
     * @param maplibregl The MapLibre library
     * @param map The map instance
     * @param source The id of the clustered source
     * @param feature The cluster feature
     */
    createMapLibreCluster(maplibregl: any, map: any, source: string, feature: any): any {
        const properties = feature.properties;
        const element = document.createElement('button');

        element.type = 'button';
        element.className = 'components-maps-cluster';
        element.textContent = String(properties.point_count_abbreviated ?? properties.point_count);
        element.setAttribute('aria-label', String(properties.point_count));

        element.addEventListener('click', async (event) => {
            event.stopPropagation();
            const zoom = await map.getSource(source).getClusterExpansionZoom(properties.cluster_id);
            map.easeTo({ center: feature.geometry.coordinates, zoom });
        });

        return new maplibregl.Marker({ element }).setLngLat(feature.geometry.coordinates);
    }
};

export default CustomMap;
