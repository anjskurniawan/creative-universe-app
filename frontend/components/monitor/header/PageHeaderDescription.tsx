import styles from "./PageHeader.module.css";
import typography from "../Typography.module.css";

export function PageHeaderDescription({ subtitle, appearance }: { subtitle: string; appearance?: "light" | "dark" }) {
  return <p className={`${typography.typography} ${styles.description} ${appearance === "dark" ? styles.dark : ""}`}>{subtitle}</p>;
}
