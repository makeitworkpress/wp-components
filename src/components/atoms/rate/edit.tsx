/**
 * Rate Block Editor
 * Attributes match Rate.php $atts
 */
import {
  BaseAttributesPanel,
  BaseAttributes,
  BlockWrapper,
  Preview,
} from "@scripts/editor";

const wp = (window as any).wp;
const { __ } = wp.i18n;
const { InspectorControls } = wp.blockEditor;
const { PanelBody, TextControl, RangeControl, ToggleControl } = wp.components;

interface RateAttributes extends Partial<BaseAttributes> {
  author: string;
  author_type: string;
  count: number;
  id: number;
  max: number;
  min: number;
  rate: boolean;
  reviewed: string;
  schema: boolean;
  value: number;
}

interface EditProps {
  attributes: RateAttributes;
  setAttributes: (attrs: Partial<RateAttributes>) => void;
}

export default function Edit({ attributes, setAttributes }: EditProps) {
  const { max, min, rate, schema, value } =
    attributes;

  return (
    <BlockWrapper>
      <InspectorControls>
        <PanelBody
          title={__("Rating Settings", "wp-components")}
          initialOpen={true}
        >
          <RangeControl
            label={__("Maximum Stars", "wp-components")}
            value={max}
            onChange={(value: number) => setAttributes({ max: value })}
            min={1}
            max={10}
          />
          <RangeControl
            label={__("Minimum Rating", "wp-components")}
            value={min}
            onChange={(value: number) => setAttributes({ min: value })}
            min={0}
            max={5}
          />
          <RangeControl
            label={__("Initial Value", "wp-components")}
            value={value}
            onChange={(val: number) => setAttributes({ value: val })}
            min={0}
            max={max || 5}
            step={0.5}
          />
          <ToggleControl
            label={__("Allow Voting", "wp-components")}
            checked={rate}
            onChange={(value: boolean) => setAttributes({ rate: value })}
            help={__("Enable user ratings", "wp-components")}
          />
        </PanelBody>

        <PanelBody
          title={__("Structured Data", "wp-components")}
          initialOpen={false}
        >
          <ToggleControl
            label={__("Add to Structured Data (JSON-LD)", "wp-components")}
            checked={schema}
            onChange={(value: boolean) => setAttributes({ schema: value })}
          />
        </PanelBody>

        <BaseAttributesPanel
          attributes={attributes}
          setAttributes={setAttributes}
        />
      </InspectorControls>

      <Preview block="wpc/rate" attributes={attributes} />
    </BlockWrapper>
  );
}
