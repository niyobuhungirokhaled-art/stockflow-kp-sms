#include "my_application.h"

#include <limits.h>
#include <unistd.h>

#include <string>

static void configure_gsettings_schema_dir() {
  char executable_path[PATH_MAX + 1] = {};
  ssize_t executable_path_length =
      readlink("/proc/self/exe", executable_path, PATH_MAX);
  if (executable_path_length <= 0) {
    return;
  }
  executable_path[executable_path_length] = '\0';

  std::string executable_dir(executable_path);
  size_t separator = executable_dir.find_last_of('/');
  if (separator == std::string::npos) {
    return;
  }
  executable_dir.erase(separator);

  std::string schema_dir = executable_dir + "/data/glib-2.0/schemas";
  if (g_file_test(schema_dir.c_str(), G_FILE_TEST_IS_DIR)) {
    g_setenv("GSETTINGS_SCHEMA_DIR", schema_dir.c_str(), TRUE);
  }
}

int main(int argc, char** argv) {
  configure_gsettings_schema_dir();
  g_autoptr(MyApplication) app = my_application_new();
  return g_application_run(G_APPLICATION(app), argc, argv);
}
