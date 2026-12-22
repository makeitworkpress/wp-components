/**
 * Color controls for the block editor, using the color pickers of WordPress with the colors and gradients of the theme.
 * The color controls are exported by the block editor package with an __experimental prefix in some versions.
 */
const wp = (window as any).wp;
const { __ } = wp.i18n;
const { BaseControl } = wp.components;

const blockEditor = wp.blockEditor;
const ColorGradientControl = blockEditor.ColorGradientControl || blockEditor.__experimentalColorGradientControl;
const useColorsAndGradients =
  blockEditor.useMultipleOriginColorsAndGradients || blockEditor.__experimentalUseMultipleOriginColorsAndGradients;

interface ColorControlProps {
  label: string;
  value: string;
  onChange: (value: string) => void;
  // Whether gradients can be selected, such as for backgrounds
  gradients?: boolean;
  help?: string;
}

/**
 * A color picker, optionally with gradients, that stores the color or gradient as css value
 */
export default function ColorControl({ label, value, onChange, gradients = false, help }: ColorControlProps) {
  const settings = useColorsAndGradients ? useColorsAndGradients() : {};
  const isGradient = typeof value === "string" && value.indexOf("gradient(") !== -1;

  if (!ColorGradientControl) {
    return <BaseControl label={label} help={help}>{value}</BaseControl>;
  }

  return (
    <BaseControl help={help} __nextHasNoMarginBottom>
      <ColorGradientControl
        label={label}
        colorValue={isGradient ? undefined : value || undefined}
        gradientValue={isGradient ? value : undefined}
        colors={settings.colors}
        gradients={gradients ? settings.gradients : undefined}
        disableCustomColors={false}
        disableCustomGradients={!gradients}
        onColorChange={(color?: string) => onChange(color || "")}
        onGradientChange={gradients ? (gradient?: string) => onChange(gradient || "") : undefined}
        clearable
        __experimentalIsRenderedInSidebar
      />
    </BaseControl>
  );
}

/**
 * Shows a value that was entered as text before the color settings of blocks existed, with a button to remove it
 */
export function LegacyValue({ label, value, onClear }: { label: string; value: string; onClear: () => void }) {
  const { Button, Notice } = wp.components;

  return (
    <Notice status="warning" isDismissible={false}>
      <p>
        <strong>{label}:</strong> <code>{value}</code>
      </p>
      <p>{__("Use the Color, Background and Border settings of the block instead.", "wp-components")}</p>
      <Button variant="secondary" onClick={onClear}>
        {__("Remove", "wp-components")}
      </Button>
    </Notice>
  );
}
