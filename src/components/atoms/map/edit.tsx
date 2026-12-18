/**
 * Map Block Editor
 */
import {
  BaseAttributesPanel,
  BaseAttributes,
  BlockWrapper,
} from "@scripts/editor";

const wp = (window as any).wp;
const { __ } = wp.i18n;
const { InspectorControls } = wp.blockEditor;
const { PanelBody, TextControl, RangeControl, ToggleControl, SelectControl } = wp.components;
const ServerSideRender = wp.serverSideRender;

interface MapAttributes extends Partial<BaseAttributes> {
  center: { lat: string; lng: string };
  cluster: boolean | { radius?: number; max_zoom?: number };
  fit: boolean;
  id: string;
  styles: string;
  type: string;
  zoom: number;
}

// The styles of OpenFreeMap that are available by name for MapLibre maps
const MAPLIBRE_STYLES = ["liberty", "bright", "positron", "dark", "fiord"];

interface EditProps {
  attributes: MapAttributes;
  setAttributes: (attrs: Partial<MapAttributes>) => void;
}

export default function Edit({ attributes, setAttributes }: EditProps) {
  const {
    center = { lat: "52.090736", lng: "5.121420" },
    cluster,
    fit,
    id,
    styles,
    type = "google",
    zoom,
  } = attributes;

  const isMapLibre = type !== "google";

  return (
    <BlockWrapper className="atom-map">
      <InspectorControls>
        <PanelBody
          title={__("Map Settings", "wp-components")}
          initialOpen={true}
        >
          <SelectControl
            label={__("Map Type", "wp-components")}
            value={type}
            options={[
              { label: __("Google Maps", "wp-components"), value: "google" },
              { label: __("OpenStreetMap (MapLibre)", "wp-components"), value: "maplibre" },
            ]}
            help={
              isMapLibre
                ? __("Free and open source, no API key needed.", "wp-components")
                : __("Requires a Google Maps API key in the configurations.", "wp-components")
            }
            onChange={(value: string) =>
              setAttributes({ type: value, styles: value === "google" ? "[]" : "liberty" })
            }
          />
          {isMapLibre && (
            <SelectControl
              label={__("Map Style", "wp-components")}
              value={MAPLIBRE_STYLES.includes(styles) ? styles : "liberty"}
              options={MAPLIBRE_STYLES.map((style) => ({
                label: style.charAt(0).toUpperCase() + style.slice(1),
                value: style,
              }))}
              onChange={(value: string) => setAttributes({ styles: value })}
            />
          )}
          <TextControl
            label={__("Map ID", "wp-components")}
            value={id}
            onChange={(value: string) => setAttributes({ id: value })}
          />
          <TextControl
            label={__("Latitude", "wp-components")}
            value={center.lat}
            onChange={(value: string) =>
              setAttributes({ center: { ...center, lat: value } })
            }
          />
          <TextControl
            label={__("Longitude", "wp-components")}
            value={center.lng}
            onChange={(value: string) =>
              setAttributes({ center: { ...center, lng: value } })
            }
          />
          <RangeControl
            label={__("Zoom Level", "wp-components")}
            value={zoom}
            onChange={(value: number) => setAttributes({ zoom: value })}
            min={1}
            max={20}
          />
          <ToggleControl
            label={__("Fit to Markers", "wp-components")}
            checked={fit}
            onChange={(value: boolean) => setAttributes({ fit: value })}
          />
          {isMapLibre && (
            <ToggleControl
              label={__("Cluster Markers", "wp-components")}
              checked={!!cluster}
              onChange={(value: boolean) => setAttributes({ cluster: value })}
            />
          )}
        </PanelBody>

        <BaseAttributesPanel
          attributes={attributes}
          setAttributes={setAttributes}
        />
      </InspectorControls>

      <ServerSideRender block="wpc/map" attributes={attributes} />
    </BlockWrapper>
  );
}
