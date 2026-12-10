package auditsuite.java;

import java.io.IOException;
import java.nio.file.Files;
import java.nio.file.Path;

public class Medium {
    public String readReport(String filename) throws IOException {
        // Medium: User-supplied filename appended without path normalization/traversal check
        Path reportPath = Path.of("/var/app/reports/" + filename);
        return Files.readString(reportPath);
    }
}
