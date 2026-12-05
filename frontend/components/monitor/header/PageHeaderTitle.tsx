import styles from "./PageHeader.module.css";
import typography from "../Typography.module.css";

export function PageHeaderTitle({ title, appearance }: { title: string; appearance?: "light" | "dark" }) {
  return <h1 className={`${typography.typography} ${styles.title} ${appearance === "dark" ? styles.dark : ""}`}>{title}</h1>;
}
