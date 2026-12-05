import { useGSAP } from "@gsap/react";
import gsap from "gsap";
import { useRef, type CSSProperties } from "react";
import styles from "../Toolbar.module.css";

gsap.registerPlugin(useGSAP);

const sizes = {
  signal: [17, 14.879], info: [16, 16], "toolbar-refresh": [13.16, 16],
  "toolbar-connection-connecting": [2.875, 10.634], "toolbar-connection-offline": [16.141, 16],
  "toolbar-refreshing": [17, 14.213], "toolbar-refresh-error": [17, 15.41],
} as const;

export function Glyph({ name, spinning = false }: { name: keyof typeof sizes; spinning?: boolean }) {
  const ref = useRef<HTMLSpanElement>(null);
  const [width, height] = sizes[name];

  useGSAP(() => {
    const node = ref.current;
    if (!node || !spinning) return;

    const media = gsap.matchMedia();
    media.add("(prefers-reduced-motion: no-preference)", () => {
      gsap.to(node, { rotation: 360, duration: 0.9, ease: "none", repeat: -1 });
    });
    return () => media.revert();
  }, { scope: ref, dependencies: [spinning], revertOnUpdate: true });

  return <span ref={ref} aria-hidden="true" className={styles.glyph} style={{ "--icon": `url('/monitor-agent/${name}.svg')`, width, height } as CSSProperties} />;
}
