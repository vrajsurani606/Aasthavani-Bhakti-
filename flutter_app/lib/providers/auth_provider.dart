import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import '../core/constants/api_constants.dart';
import '../core/services/api_service.dart';
import '../models/user_model.dart';

class AuthProvider extends ChangeNotifier {
  final ApiService _apiService = ApiService();
  UserModel? _currentUser;
  bool _isLoading = false;
  String? _errorMessage;

  UserModel? get currentUser => _currentUser;
  bool get isLoading => _isLoading;
  String? get errorMessage => _errorMessage;
  bool get isAuthenticated => _currentUser != null;

  String _extractErrorMessage(Object e, String fallback) {
    if (e is DioException) {
      final data = e.response?.data;
      if (data is Map<String, dynamic>) {
        final msg = data['message'];
        if (msg is String && msg.isNotEmpty) {
          return msg;
        }
      }
    }
    return fallback;
  }

  Future<bool> sendOtp(String phone, String countryCode) async {
    _isLoading = true;
    _errorMessage = null;
    notifyListeners();

    try {
      final res = await _apiService.client.post(ApiConstants.sendOtp, data: {
        'phone': phone,
        'country_code': countryCode,
      });

      _isLoading = false;
      if (res.data['success'] == true) {
        notifyListeners();
        return true;
      }

      _errorMessage = res.data['message'] ?? 'Failed to send OTP';
      notifyListeners();
      return false;
    } catch (e) {
      _isLoading = false;
      _errorMessage = _extractErrorMessage(e, 'Failed to send OTP. Please try again.');
      notifyListeners();
      return false;
    }
  }

  Future<bool> verifyOtp(String phone, String countryCode, String otp) async {
    _isLoading = true;
    _errorMessage = null;
    notifyListeners();

    try {
      final res = await _apiService.client.post(ApiConstants.verifyOtp, data: {
        'phone': phone,
        'country_code': countryCode,
        'otp': otp,
        'device_type': 'android',
      });

      if (res.data['success'] == true) {
        final token = res.data['token'];
        await _apiService.saveAuthToken(token);
        _currentUser = UserModel.fromJson(res.data['user']);
        _isLoading = false;
        notifyListeners();
        return true;
      }

      _isLoading = false;
      _errorMessage = res.data['message'] ?? 'Invalid OTP';
      notifyListeners();
      return false;
    } catch (e) {
      _isLoading = false;
      _errorMessage = _extractErrorMessage(e, 'OTP verification failed. Please try again.');
      notifyListeners();
      return false;
    }
  }

  Future<void> checkAuthStatus() async {
    final token = await _apiService.getAuthToken();
    if (token == null) {
      _currentUser = null;
      notifyListeners();
      return;
    }
    try {
      final res = await _apiService.client.get(ApiConstants.profile);
      if (res.data['success'] == true) {
        _currentUser = UserModel.fromJson(res.data['data']);
        notifyListeners();
      }
    } catch (_) {}
  }

  Future<void> logout() async {
    try {
      await _apiService.client.post(ApiConstants.logout);
    } catch (_) {}
    await _apiService.clearAuthToken();
    _currentUser = null;
    notifyListeners();
  }

  Future<bool> deleteAccount() async {
    _isLoading = true;
    _errorMessage = null;
    notifyListeners();
    try {
      final res = await _apiService.client.delete(ApiConstants.deleteAccount);
      _isLoading = false;
      if (res.data['success'] == true) {
        await _apiService.clearAuthToken();
        _currentUser = null;
        notifyListeners();
        return true;
      }
      _errorMessage = res.data['message'] ?? 'Unable to delete account.';
      notifyListeners();
      return false;
    } catch (e) {
      _isLoading = false;
      _errorMessage = _extractErrorMessage(e, 'Unable to delete account. Please try again.');
      notifyListeners();
      return false;
    }
  }
}
