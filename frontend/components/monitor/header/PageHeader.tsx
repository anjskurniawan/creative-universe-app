import { PageHeaderTitle } from "./PageHeaderTitle";
import { PageHeaderDescription } from "./PageHeaderDescription";
import styles from "./PageHeader.module.css";

export function PageHeader({ title, subtitle, showSubtitle = true, appearance = "light" }: {
  title: string;
  subtitle?: string;
  showSubtitle?: boolean;
  appearance?: "light" | "dark";
}) {
  return <header className={`${styles.header} ${appearance === "dark" ? styles.dark : ""}`} data-page-header>
    <PageHeaderTitle title={title} />
    {showSubtitle && subtitle && <PageHeaderDescription subtitle={subtitle} />}
  </header>;
}
