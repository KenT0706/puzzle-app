// CrossWork logo: the training-session photo, cropped to a circle (see /public/logo.jpg).
export default function Logo({ size = 46 }) {
  return (
    <img
      className="brand-photo"
      src="/logo.jpg"
      width={size}
      height={size}
      alt="CrossWork"
    />
  );
}
