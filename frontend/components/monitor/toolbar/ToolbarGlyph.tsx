import { useEffect, useRef, type CSSProperties } from "react";
import styles from "../Toolbar.module.css";
const sizes = {
  signal: [17, 14.879], info: [16, 16], "toolbar-refresh": [13.16, 16],
  "toolbar-connection-connecting": [2.875, 10.634], "toolbar-connection-offline": [16.141, 16],
  "toolbar-refreshing": [17, 14.213], "toolbar-refresh-error": [17, 15.41],
} as const;

export function Glyph({ name, spinning = false }: { name: keyof typeof sizes; spinning?: boolean }) {
  const ref = useRef<HTMLSpanElement>(null);
  const [width, height] = sizes[name];
  useEffect(() => {
    const node = ref.current;
    if (!node || !spinning) return;
    const preference = window.matchMedia("(prefers-reduced-motion: reduce)");
    let animation: Animation | undefined;
    function sync() {
      animation?.cancel();
      if (!preference.matches) animation = node?.animate([{ transform: "rotate(0deg)" }, { transform: "rotate(360deg)" }], { duration: 900, iterations: Infinity });
    }
    sync();
    preference.addEventListener("change", sync);
    return () => { animation?.cancel(); preference.removeEventListener("change", sync); };
  }, [spinning]);

  return <span ref={ref} aria-hidden="true" className={styles.glyph} style={{ "--icon": `url('/monitor-agent/${name}.svg')`, width, height } as CSSProperties} />;
}
