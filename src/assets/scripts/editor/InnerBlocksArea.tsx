/**
 * InnerBlocksArea - The inner blocks of molecules such as the header, footer and section
 *
 * Renders the markup of the molecule around the inner blocks, so the editor resembles the front-end.
 * Blocks that still use atoms (or other properties that are rendered on the server) show a preview of these above the inner blocks.
 */
import Preview from "./Preview";

const wp = (window as any).wp;
const { InnerBlocks } = wp.blockEditor;

interface InnerBlocksAreaProps {
  block: string;
  attributes: { [key: string]: any };
  // Whether the block has content that is rendered on the server, such as atoms set through the attributes
  legacy: boolean;
  // The classes of the molecule and of the element that contains its atoms
  className: string;
  areaClassName: string;
  container: boolean;
  tagName?: string;
  // The blocks that are added to a new block
  template?: Array<[string, object?]>;
}

export default function InnerBlocksArea({
  block,
  attributes,
  legacy,
  className,
  areaClassName,
  container,
  tagName = "div",
  template,
}: InnerBlocksAreaProps) {
  const custom = attributes.attributes?.class ? ` ${attributes.attributes.class}` : "";
  const innerBlocks = (
    <InnerBlocks
      template={legacy ? undefined : template}
      renderAppender={InnerBlocks.ButtonBlockAppender}
    />
  );

  return (
    <>
      {legacy && <Preview block={block} attributes={attributes} />}
      {wp.element.createElement(
        tagName,
        { className: `${className}${custom}` },
        <div className={areaClassName}>
          {container ? <div className="components-container">{innerBlocks}</div> : innerBlocks}
        </div>,
      )}
    </>
  );
}

/**
 * Saves the inner blocks. The molecule itself is rendered on the server.
 */
export function saveInnerBlocks() {
  return <InnerBlocks.Content />;
}
