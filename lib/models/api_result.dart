class ApiResult<T> {
  final bool isSuccess;
  final String? message;
  final String? errorDetails;
  final T? data;

  ApiResult.success(this.data, {this.message})
      : isSuccess = true,
        errorDetails = null;

  ApiResult.failure(this.message, {this.errorDetails})
      : isSuccess = false,
        data = null;
}
