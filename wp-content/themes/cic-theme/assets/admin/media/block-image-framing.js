(() => {
  const { addFilter } = wp.hooks;
  const { createElement: h, Fragment } = wp.element;
  const { InspectorControls } = wp.blockEditor;
  const { Button, PanelBody, RangeControl } = wp.components;
  const supported = ["core/image", "core/cover", "core/media-text"];
  const defaults = { x: 50, y: 50, zoom: 100 };

  wp.domReady(() => {
    if (window.cicCustomThumbnail) {
      wp.data.dispatch("core/edit-post")?.removeEditorPanel?.("featured-image");
      wp.data.dispatch("core/editor")?.removeEditorPanel?.("featured-image");
    }
  });

  function imageUrl(name, attributes) {
    if (name === "core/cover") return attributes.backgroundType !== "video" && attributes.url;
    if (name === "core/media-text") return attributes.mediaType === "image" && attributes.mediaUrl;
    return attributes.url;
  }

  addFilter("editor.BlockEdit", "cic/block-image-frame", (BlockEdit) => (props) => {
    const { attributes, name, isSelected, setAttributes } = props;
    const content = h(BlockEdit, props);
    if (!isSelected || !supported.includes(name)) return content;
    const url = imageUrl(name, attributes);
    if (!url) return content;
    const saved = attributes.cicImageFrame;
    const values = saved?.url === url ? saved : defaults;
    const position = `${values.x}% ${values.y}%`;
    const fields = [
      ["x", "Horizontal position"],
      ["y", "Vertical position"],
      ["zoom", "Zoom"],
    ];
    return h(
      Fragment,
      null,
      content,
      h(
        InspectorControls,
        null,
        h(
          PanelBody,
          { title: "Image framing", initialOpen: false },
          h(
            "div",
            {
              className: "cic-image-frame-preview",
              style: { aspectRatio: "16 / 10", overflow: "hidden", marginBottom: "14px" },
            },
            h("img", {
              src: url,
              alt: "",
              style: {
                display: "block",
                width: "100%",
                height: "100%",
                objectFit: "cover",
                objectPosition: position,
                transformOrigin: position,
                scale: values.zoom / 100,
              },
            }),
          ),
          ...fields.map(([key, label]) =>
            h(RangeControl, {
              key,
              label,
              value: values[key],
              min: key === "zoom" ? 100 : 0,
              max: key === "zoom" ? 200 : 100,
              onChange: (value) =>
                setAttributes({ cicImageFrame: { ...values, url, [key]: value } }),
            }),
          ),
          h(
            Button,
            { variant: "secondary", onClick: () => setAttributes({ cicImageFrame: undefined }) },
            "Reset framing",
          ),
        ),
      ),
    );
  });
})();
